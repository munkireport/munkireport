#!/usr/local/munkireport/munkireport-python3
"""
Filter the results of munki's MANAGED_INSTALL_REPORT.plist
to these items: 'EndTime', 'StartTime', 'ManifestName', 'ManagedInstallVersion'
'Errors', 'Warnings', 'RunType'

Version: 1.2 - Skip writing empty cache when ManagedInstallReport.plist is missing
(avoids uploading {} and server "Could not parse data"). Keep prior cache/hash.
"""

import plistlib
import sys
import os
import CoreFoundation
import subprocess

VERSION = '1.2'
DEBUG = False

# Path to the default munki install dir
default_install_dir = '/Library/Managed Installs'

# Checks munki preferences to see where the install directory is set to.
managed_install_dir = CoreFoundation.CFPreferencesCopyAppValue(
    "ManagedInstallDir", "ManagedInstalls")

# Set the paths based on munki's configuration.
if managed_install_dir:
    MANAGED_INSTALL_REPORT = os.path.join(
        managed_install_dir, 'ManagedInstallReport.plist')
else:
    MANAGED_INSTALL_REPORT = os.path.join(
        default_install_dir, 'ManagedInstallReport.plist')

def dict_from_plist(path):
    """Returns a dict based on plist found in path"""
    try:
        with open(path, 'rb') as fp:
            return plistlib.load(fp)
    except Exception as message:
        raise Exception("Error creating plist from output: %s" % message)

def unique_list(seq):
    seen = set()
    seen_add = seen.add
    return [x for x in seq if not (x in seen or seen_add(x))]

def get_clamshell_state():
    try:
        result = subprocess.run(
            ["ioreg", "-r", "-k", "AppleClamshellState"],
            capture_output=True,
            text=True
        )
        return '"AppleClamshellState" = Yes' in result.stdout
    except Exception as e:
        print(f"Error checking clamshell state: {e}")
        return False

def main():
    """Main"""

    cachedir = '%s/cache' % os.path.dirname(os.path.realpath(__file__))
    output_plist = os.path.join(cachedir, 'munkireport.plist')

    # Check if MANAGED_INSTALL_REPORT exists
    if not os.path.exists(MANAGED_INSTALL_REPORT):
        print('%s is missing.' % MANAGED_INSTALL_REPORT)
        # Keep prior cache so we do not upload an empty dict (181B) and error.
        if os.path.exists(output_plist):
            print('Keeping existing munkireport cache.')
        return

    install_report = dict_from_plist(MANAGED_INSTALL_REPORT)

    # Collect Errors, Warnings (as JSON?)
    # EndTime, StartTime, ManifestName, (Conditions->catalogs?)
    # ManagedInstallVersion
    # Some statistics

    # pylint: disable=E1103
    report_list = {}
    items = ['EndTime', 'StartTime', 'ManifestName', 'ManagedInstallVersion',
             'Errors', 'Warnings', 'RunType']

    # Check the clamshell state
    clamshell_closed = get_clamshell_state()

    for item in items:
        # Only list unique errors/warnings. Munki lists missing catalogs for each section: 
        # Check for installs, Check for removals, Check for managed updates
        # causing duplicate entries for the same catalog.
        if item == 'Errors':
            if install_report.get(item):
                errors = install_report[item]
                if clamshell_closed:
                    # Filter out errors containing ": (-100" only if clamshell_closed is True
                    errors = [error for error in errors if ": (-100" not in error]
                report_list[item] = unique_list(errors)
        
        elif item == 'Warnings':
            if install_report.get(item):
                warnings = install_report[item]
                if clamshell_closed:
                    # Filter out warnings containing ": (-100" only if clamshell_closed is True
                    warnings = [warning for warning in warnings if ": (-100" not in warning]
                report_list[item] = unique_list(warnings)
        
        else:
            if install_report.get(item):
                report_list[item] = install_report[item]

    # pylint: enable=E1103

    if DEBUG:
        PP.pprint(report_list)

    # Nothing useful extracted — keep prior cache rather than upload {}.
    if not report_list:
        print('No munkireport fields found; keeping existing cache if any.')
        return

    # Write report to cache
    if not os.path.exists(cachedir):
        os.makedirs(cachedir)
    with open(output_plist, 'wb') as fp:
        plistlib.dump(report_list, fp, fmt=plistlib.FMT_XML)

if __name__ == "__main__":
    main()
