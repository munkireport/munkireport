<?php

use CFPropertyList\CFPropertyList;
use munkireport\processors\Processor;

class Munkireport_processor extends Processor
{
    public function run($data)
    {
        if (! $data) {
            throw new Exception(
                "Error Processing Request: No data found", 1
            );
        }

        // Parse plist or YAML data
        $trimmedData = ltrim($data);
        if (strpos($trimmedData, '<?xml') === 0 || strpos($trimmedData, '<!DOCTYPE plist') !== false || strpos($trimmedData, '<plist') !== false) {
            $parser = new CFPropertyList();
            $parser->parse($data, CFPropertyList::FORMAT_XML);
            $mylist = $parser->toArray();
        } else {
            $mylist = \Symfony\Component\Yaml\Yaml::parse($data);
        }

        // Empty dict (e.g. client ran while ManagedInstallReport.plist was
        // missing) is not an error — keep prior DB row, same as managedinstalls.
        if (! $mylist) {
            return $this;
        }
        
        $modelData = [
            'serial_number' => $this->serial_number,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // Translate plist keys to db keys
        $translate = [
            'ManagedInstallVersion' => 'version',
            'ManifestName' => 'manifestname',
            'RunType' => 'runtype',
            'StartTime' => 'starttime',
            'EndTime' => 'endtime',
        ];

        foreach ($translate as $key => $dbkey) {
            if (array_key_exists($key, $mylist)) {
                $modelData[$dbkey] = $mylist[$key];
            }
        }

        // Parse errors and warnings
        $errorsWarnings = ['Errors' => 'error_json', 'Warnings' => 'warning_json'];
        foreach ($errorsWarnings as $key => $json) {
            $dbkey = strtolower($key);
            if (isset($mylist[$key]) && is_array($mylist[$key])) {
                // Store count
                $modelData[$dbkey] = count($mylist[$key]);

                // Store json
                $modelData[$json] = json_encode($mylist[$key]);
            } else {
                // reset
                $modelData[$dbkey] = 0;
                $modelData[$json] = json_encode([]);
            }
        }
        
        $model = Munkireport_model::updateOrCreate(
            ['serial_number' => $this->serial_number], $modelData
        );

        $this->_storeEvents($modelData);

        return $this;
    }

    private function _storeEvents($modelData)
    {
        // Store apropriate event:
        if ($modelData['errors'] == 1) {
            $this->store_event(
                'danger',
                'munki.error',
                json_encode(
                    [
                        'error' => truncate_string(
                            $this->_firstJsonString($modelData['error_json'])
                        )
                    ]
                )
            );
        } elseif ($modelData['errors'] > 1) {
            $this->store_event(
                'danger',
                'munki.error',
                json_encode(['count' => $modelData['errors']])
            );
        } elseif ($modelData['warnings'] == 1) {
            $this->store_event(
                'warning',
                'munki.warning',
                json_encode(
                    [
                        'warning' => truncate_string(
                            $this->_firstJsonString($modelData['warning_json'])
                        )
                    ]
                )
            );
        } elseif ($modelData['warnings'] > 1) {
            $this->store_event(
                'warning',
                'munki.warning',
                json_encode(['count' => $modelData['warnings']])
            );
        } else {
            // Delete event
            $this->delete_event();
        }
    }

    /**
     * First string entry from a JSON array, or '' if missing/invalid.
     *
     * @param string|null $json
     * @return string
     */
    private function _firstJsonString($json)
    {
        $decoded = json_decode($json);
        if (! is_array($decoded) || ! isset($decoded[0])) {
            return '';
        }
        if (is_scalar($decoded[0])) {
            return (string) $decoded[0];
        }
        return '';
    }
}
