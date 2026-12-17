<?php
// English-only text. The t() helper stays so every page keeps working.
function translations(): array {
    return [
        "en" => [
            "workspace" => "Workspace", "dashboard" => "Dashboard",
            "register_visitor" => "Register visitor", "pre_registration" => "Pre-registration",
            "checkout" => "Check-out", "visitor_records" => "Visitor records",
            "reports" => "Reports", "users" => "Users", "my_visitors" => "My visitors",
            "notifications" => "Notifications", "audit_log" => "Audit log", "log_out" => "Log out",
            "full_name" => "Visitor Full Name", "mobile" => "Mobile Number",
            "nic" => "NIC / Passport Number", "company" => "Company / Organization",
            "purpose" => "Purpose of Visit", "person_to_visit" => "Person to Visit",
            "select_host" => "Select who they are meeting",
            "register_btn" => "Register visitor", "photo" => "Visitor photo",
            "take_photo" => "Start camera", "capture" => "Capture", "retake" => "Retake photo",
            "camera_unavailable" => "Camera not available. You can register without a photo.",
        ],
    ];
}

function t(string $key): string {
    static $all = null;
    $all ??= translations();
    return $all["en"][$key] ?? $key;
}