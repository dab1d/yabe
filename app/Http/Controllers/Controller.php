<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;

abstract class Controller
{
    // Message of a business-rule trigger (RAISE EXCEPTION, SQLSTATE P0001, schema.sql), or null for any other database error.
    // shortcut: every P0001 counts as a message for the user, give the triggers their own ERRCODE if one ever isn't
    protected function ruleViolation(QueryException $e): ?string
    {
        if ($e->getCode() !== 'P0001') {
            return null;
        }

        // the first line is "<severity>:  <message>", the severity word changes with the server language, so drop it whatever it is
        return preg_replace('/^[^:]*:\s*/', '', strtok($e->errorInfo[2] ?? '', "\n"));
    }
}
