<?php

return [

    /**
     * 📋 Tables.
     *
     * The activity (`account_events`), on the connection of Guardian's tables
     * (`guardian.database_connection`). Don't rename them after migrating: the rollback reads these names.
     */
    'tables' => [
        'account_events' => 'guardian_account_events',
    ],

    /**
     * 📜 Events.
     *
     * What the fortresses with the plugin keep, unless they choose themselves: `only` (`null` keeps the
     * recommended ones, all but `logged_out`, `login_paused`, `logged_in_from_new_device` and those a plugin
     * marks so) and `except` take `AccountEvent` cases, those of the plugins, or their values. Keeping
     * `logged_in_from_new_device` needs the devices plugin on the fortress.
     */
    'only' => null,

    'except' => [],

    /**
     * 🧹 Pruning.
     *
     * `guardian:prune` deletes the events older than this many days: their IP address and browser are
     * personal data.
     */
    'prune' => [
        'account_events_days' => (int) env('GUARDIAN_PRUNE_ACCOUNT_EVENTS_DAYS', 90),
    ],

];
