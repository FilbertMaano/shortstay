<?php
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = strip_tags($data);
    return $data;
}

$json_path = 'data/amenities_rules.json';

function render_calendar(int $year, int $month, array $booked)
{
    $first_day = new DateTime("$year-$month-01");
    $days_in_month = $first_day->format('t');
    $start_week = (int)$first_day->format('w');
    $today = new DateTime();
    $today_ymd = $today->format('Y-m-d');

    $html = '<div class="col-12">
                <h6 class="text-center mb-3">' . $first_day->format('F Y') . '</h6>
                <table class="table table-sm table-bordered text-center">
                    <thead class="table-light"><tr>
                        <th>Su</th><th>Mo</th><th>Tu</th><th>We</th><th>Th</th><th>Fr</th><th>Sa</th>
                    </tr></thead>
                    <tbody><tr>';

    // empty cells before the 1st day
    for ($i = 0; $i < $start_week; $i++) {
        $html .= '<td></td>';
    }

    // loop days
    for ($day = 1; $day <= $days_in_month; $day++) {
        $current = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $is_today = ($current === $today_ymd);
        $class = '';

        if (isset($booked[$current])) {
            // color for booked
            $class = 'bg-danger-subtle text-danger';
        } else {
            // color fo available
            $class = 'bg-success-subtle text-success';
        }

        if ($is_today) $class .= ' fw-bold';

        $html .= "<td class=\"{$class}\">{$day}</td>";

        // new row after Saturday
        if (($start_week + $day) % 7 === 0 && $day < $days_in_month) {
            $html .= '</tr><tr>';
        }
    }

    // fill remaining cells
    $remaining = (7 - (($start_week + $days_in_month) % 7)) % 7;
    for ($i = 0; $i < $remaining; $i++) {
        $html .= '<td></td>';
    }

    $html .= '</tr></tbody></table></div>';
    return $html;
}
