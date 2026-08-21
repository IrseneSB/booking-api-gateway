<?php

namespace App\GraphQL\Queries;

use App\Models\Booking;
use App\Models\Resource;

final class BookingQuery
{
    public function checkAvailability($_, array $args)
    {
        $type = $args['type'];
        $from = $args['from'];
        $to = $args['to'];

        $bookedResourceIds = Booking::where('status', 'confirmed')
            ->where('start_time', '<', $to)
            ->where('end_time', '>', $from)
            ->pluck('resource_id');

        return Resource::where('type', $type)
            ->whereNotIn('id', $bookedResourceIds)
            ->get();
    }
}