<?php

return [

    /**
     * 📋 Table.
     *
     * The activity, on the connection of Guardian's tables (`guardian.database_connection`).
     * Don't rename it after migrating: the rollback reads this name.
     */
    'table' => 'account_events',

    /**
     * 📜 Events.
     *
     * What the fortresses with the plugin keep, unless they choose themselves: `only` (`null` keeps the
     * recommended ones, all but `logout`, `new_device` and those a plugin marks so) and `except` take
     * `AccountEvent` cases, those of the plugins, or their values.
     */
    'only' => null,

    'except' => [],

    /**
     * 🧹 Pruning.
     *
     * `guardian:prune` deletes the events older than this many days: their IP address and browser are
     * personal data.
     */
    'prune_days' => (int) env('GUARDIAN_PRUNE_ACCOUNT_EVENTS_DAYS', 90),

];
