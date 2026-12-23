<?php
/**
 * ICTHospital - the permission catalogue and the roles it applies to.
 *
 * This list used to be duplicated, once in PermissionController and once inside
 * permission.blade.php. The two had to stay in the same order or the checkbox
 * grid read the wrong rows, so it now lives here and both read it from config.
 *
 * The labels replace the school catalogue inherited from ICTSchool, which granted
 * rights over students, classes, exams, marks and school fees.
 *
 * `permission_name` in the database is the label lowercased with spaces turned
 * into underscores, so changing a label changes the stored key. Add to the end of
 * the list rather than reordering it if you already have permissions saved.
 *
 * Copyright (c) ICT Innovations <https://www.ictinnovations.com>
 * Part of ICTHospital <https://www.icthospital.com>
 * Licensed under the GNU General Public License v3.0.
 */

return [

    /*
     * Roles the permission grid has a column for. The key is stored in
     * permission.permission_group and matched against users.group in lower case.
     */
    'groups' => [
        'admin' => 'Admin',
        'doctor' => 'Doctors',
        'nurse' => 'Nurses',
        'accountant' => 'Accountants',
        'receptionist' => 'Receptionists',
    ],

    'permissions' => [
        'Patient View',
        'Patient Add',
        'Patient Update',
        'Patient Delete',
        'Admission View',
        'Admission Add',
        'Admission Discharge',
        'Bed View',
        'Ward View',
        'Ward Add',
        'Ward Update',
        'Ward Delete',
        'Doctor View',
        'Doctor Add',
        'Doctor Update',
        'Doctor Delete',
        'Payment Add',
        'Payment Update',
        'Payment Delete',
        'Invoice View',
        'View Payment Reports',
        'Service View',
        'Service Add',
        'Service Update',
        'Service Delete',
        'Branch View',
        'Branch Add',
        'Branch Update',
        'Doctor Share View',
        'Doctor Share Approve',
        'Cash Close',
        'Cash Close All Users',
    ],
];
