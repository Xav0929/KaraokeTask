<?php

return [
    // The REST API is for the Expo mobile app. Off unless API_ENABLED=true is set.
    'api' => (bool) env('API_ENABLED', false),
];