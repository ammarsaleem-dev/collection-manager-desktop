<?php

return [
    'escalation' => [
        'supervisor_days' => (int) env('COLLECTION_ESCALATION_SUPERVISOR_DAYS', 15),
        'manager_days' => (int) env('COLLECTION_ESCALATION_MANAGER_DAYS', 60),
        'critical_days' => (int) env('COLLECTION_ESCALATION_CRITICAL_DAYS', 90),
        'supervisor_missed_promises' => (int) env('COLLECTION_ESCALATION_SUPERVISOR_MISSED_PROMISES', 2),
        'manager_missed_promises' => (int) env('COLLECTION_ESCALATION_MANAGER_MISSED_PROMISES', 3),
    ],
];
