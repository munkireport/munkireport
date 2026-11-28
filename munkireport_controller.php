<?php

/**
 * Munkireport module class
 *
 * @package munkireport
 * @author
 **/
class Munkireport_controller extends Module_controller
{ 
    /*** Protect methods with auth! ****/
    public function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__) .'/';
        $this->view_path = $this->module_path . 'views/';
    }

    /**
     * Default method
     *
     * @author AvB
     **/
    public function index()
    {
        echo "You've loaded the munkireport module!";
    }

    /**
     * Retrieve data in json format
     *
     **/
    public function get_data($serial_number = '')
    {
        $obj = new View();

        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
        }
        $columns = [
          'runtype',
          'version',
          'errors',
          'warnings',
          'manifestname',
          'error_json',
          'warning_json',
          'starttime',
          'endtime'
        ];

        $out = Munkireport_model::select($columns)
            ->whereSerialNumber($serial_number)
            ->filter()
            ->first();

        $obj->view('json', array('msg' => $out));
    }

    /**
     * Get manifests statistics
     *
     *
     **/
    public function get_manifest_stats()
    {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => array('error' => 'Not authorized')));
        } else {
          $out = Munkireport_model::selectRaw('count(1) AS count, manifestname')
            ->filter()
            ->groupBy('manifestname')
            ->orderBy('count', 'desc')
            ->get()
            ->toArray();

            $obj->view('json', array('msg' => $out));
        }
    }

    /**
    * Get munki versions
     *
     *
     **/
    public function get_versions()
    {
        $obj = new View();
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => array('error' => 'Not authorized')));
        } else {
            // $mrm = new Munkireport_model();
            $out = Munkireport_model::selectRaw('version, count(*) AS count')
              ->filter()
              ->groupBy('version')
              ->orderBy('count', 'desc')
              ->get()
              ->toArray();

            $obj->view('json', ['msg' => $out]);
        }
    }

    /**
     * Get statistics
     *   *
     * @param integer $hours Number of hours to get stats from
     **/
    public function get_stats($hours = 24)
    {
        $timestamp = date('Y-m-d H:i:s', time() - 60 * 60 * (int) $hours);
        $out = Munkireport_model::selectRaw('sum(errors > 0) as error, sum(warnings > 0) as warning')
            ->filter()
            ->where('munkireport.timestamp', '>', $timestamp)
            ->first();
        
        $obj = new View();
        $obj->view('json', array('msg' => $out));
    }

    public function get_errors($max = 5)
    {
        $out = array();
        if (! $this->authorized()) {
            $out['error'] = 'Not authorized';
        } else {
            $rows = Munkireport_model::select('error_json')
                ->where('errors', '>', 0)
                ->filter()
                ->get();
            $out = $this->count_json_messages($rows, 'error_json', (int) $max);
        }
        $obj = new View();
        $obj->view('json', ['msg' => $out]);
    }

    public function get_warnings($max = 5)
    {
        $out = array();
        if (! $this->authorized()) {
            $out['error'] = 'Not authorized';
        } else {
            $rows = Munkireport_model::select('warning_json')
                ->where('warnings', '>', 0)
                ->filter()
                ->get();
            $out = $this->count_json_messages($rows, 'warning_json', (int) $max);
        }
        $obj = new View();
        $obj->view('json', ['msg' => $out]);
    }

    /**
     * Count machines per individual message inside a JSON array column.
     * Each machine contributes at most once per distinct message.
     */
    private function count_json_messages($rows, $column, $max)
    {
        $counts = [];
        foreach ($rows as $row) {
            $raw = $row->{$column};
            if ($raw === null || $raw === '') {
                continue;
            }
            $parsed = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $messages = [trim((string) $raw)];
            } elseif (is_array($parsed)) {
                $messages = $parsed;
            } elseif ($parsed === null || $parsed === '') {
                continue;
            } else {
                $messages = [(string) $parsed];
            }

            $seen = [];
            foreach ($messages as $message) {
                $message = trim((string) $message);
                if ($message === '' || isset($seen[$message]) || $this->is_blank_munki_message($message)) {
                    continue;
                }
                $seen[$message] = true;
                if (! isset($counts[$message])) {
                    $counts[$message] = 0;
                }
                $counts[$message]++;
            }
        }

        arsort($counts);
        $out = [];
        foreach (array_slice($counts, 0, max(0, $max), true) as $message => $count) {
            $out[] = [
                $column => $message,
                'count' => $count,
            ];
        }
        return $out;
    }

    /**
     * Skip empty / non-textual messages (bare ERROR:/WARNING:, separators, percents).
     * Not product- or installer-specific — only requires at least one letter.
     */
    private function is_blank_munki_message($message)
    {
        $text = preg_replace('/^(ERROR|WARNING):\s*/i', '', $message);
        $text = trim((string) $text);
        if ($text === '') {
            return true;
        }
        return ! preg_match('/\p{L}/u', $text);
    }

    /**
     * Get listing data with converted timestamps
     *
     **/
    public function get_listing_data()
    {
        $obj = new View();
        
        if (! $this->authorized()) {
            $obj->view('json', array('msg' => 'Not authorized'));
            return;
        }

        // Custom SQL query with timestamp conversion and sync calculation
        $sql = "SELECT 
            machine.computer_name,
            reportdata.serial_number,
            reportdata.long_username,
            reportdata.remote_ip,
            machine.os_version,
            munkireport.version,
            reportdata.timestamp as last_seen,
            UNIX_TIMESTAMP(munkireport.starttime) as last_munki_run,
            ROUND((reportdata.timestamp - UNIX_TIMESTAMP(munkireport.starttime)) / 86400, 1) as sync_days,
            munkireport.runtype,
            munkireport.errors,
            munkireport.warnings,
            munkireport.manifestname
        FROM reportdata 
        LEFT JOIN machine USING (serial_number)
        LEFT JOIN munkireport USING (serial_number)
        " . get_machine_group_filter();

        $queryobj = new Munkireport_model();
        $result = $queryobj->query($sql);
        
        $obj->view('json', array('msg' => $result));
    }

} // END class munkireport_module
