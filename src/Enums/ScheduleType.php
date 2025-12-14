<?php

namespace Ameax\ContentContainerCore\Enums;

/**
 * Schedule types for container visibility scheduling.
 */
enum ScheduleType: string
{
    case NONE = 'none';
    case FIXED = 'fixed';
    case RECURRING = 'recurring';
}
