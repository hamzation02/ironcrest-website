<?php
// IRONCREST form settings. Edit this file on the server; do not share it publicly.
return [
    'company'       => 'IRONCREST Projects Limited',
    'to_email'      => 'info@ironcrestprojectsltd.com', // where enquiries are delivered
    'from_email'    => 'info@ironcrestprojectsltd.com', // must be a real mailbox on your domain
    'send_ack'      => true,                          // email a receipt to the customer
    'max_files'     => 5,
    'max_file_mb'   => 10,
    'rate_per_hour' => 5,                             // submissions per visitor per hour
    'private_dir'   => '',                            // leave empty: uses a folder outside public_html, or ./private
    'min_seconds'   => 3,                             // reject forms sent faster than this
];
