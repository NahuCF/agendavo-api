<?php

namespace App\Enums;

enum SystemPermission: string
{
    case MANAGE_CALENDAR_EVENTS = 'manage_calendar_events';
    case VIEW_CALENDAR_EVENTS = 'view_calendar_events';
    case MANAGE_TEAM_MEMBERS = 'manage_team_members';
    case VIEW_TEAM_MEMBERS = 'view_team_members';
    case MANAGE_ACCOUNT_SETTINGS = 'manage_account_settings';
    case VIEW_ACCOUNT_SETTINGS = 'view_account_settings';
    case MANAGE_INTEGRATIONS = 'manage_integrations';
    case VIEW_INTEGRATIONS = 'view_integrations';
}