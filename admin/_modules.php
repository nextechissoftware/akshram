<?php
$MODULES = [
    'services' => ['Services', 'bi-briefcase', 'sort_order, id', ['image', 'title', 'board', 'timeline', 'is_active'], [
        'title' => ['Service title', 'text', ['required' => true]],
        'slug' => ['URL slug', 'text', ['required' => true, 'hint' => 'lowercase-with-dashes, e.g. cbse-new-affiliation']],
        'board' => ['Board', 'select', ['options' => ['CBSE', 'CISCE', 'State', 'All']]],
        'icon' => ['Icon', 'icon', ['hint' => 'Bootstrap icon class, e.g. bi-patch-check']],
        'timeline' => ['Typical timeline', 'text'],
        'summary' => ['Short summary', 'textarea', ['required' => true]],
        'details' => ['Details (blank line = new paragraph)', 'textarea'],
        'deliverables' => ['Deliverables (one per line)', 'textarea'],
        'image' => ['Image', 'image'],
        'sort_order' => ['Sort order', 'number'],
        'is_active' => ['Published', 'checkbox', ['default' => 1]],
    ]],
    'updates' => ['Board Updates', 'bi-megaphone', 'publish_date DESC', ['title', 'category', 'publish_date', 'is_active'], [
        'title' => ['Title', 'text', ['required' => true]],
        'category' => ['Category', 'select', ['options' => ['CBSE', 'CISCE', 'State', 'Guide', 'Compliance', 'News']]],
        'publish_date' => ['Date', 'date', ['required' => true, 'default' => 'today']],
        'summary' => ['Summary', 'textarea'],
        'link' => ['Official link (optional)', 'text'],
        'attachment' => ['Attachment (PDF)', 'file'],
        'is_active' => ['Published', 'checkbox', ['default' => 1]],
    ]],
    'testimonials' => ['Testimonials', 'bi-chat-quote', 'id DESC', ['photo', 'name', 'school', 'rating', 'is_active'], [
        'name' => ['Name', 'text', ['required' => true]],
        'role' => ['Role', 'text'],
        'school' => ['School', 'text'],
        'message' => ['Testimonial', 'textarea', ['required' => true]],
        'photo' => ['Photo', 'image'],
        'rating' => ['Rating', 'select', ['options' => ['5', '4', '3']]],
        'is_active' => ['Published', 'checkbox', ['default' => 1]],
    ]],
    'team' => ['Team', 'bi-people', 'sort_order, id', ['photo', 'name', 'designation'], [
        'name' => ['Name', 'text', ['required' => true]],
        'designation' => ['Designation', 'text'],
        'bio' => ['Short bio', 'textarea'],
        'photo' => ['Photo', 'image'],
        'linkedin' => ['LinkedIn URL', 'text'],
        'sort_order' => ['Sort order', 'number'],
    ]],
    'faqs' => ['FAQs', 'bi-question-circle', 'sort_order, id', ['question'], [
        'question' => ['Question', 'text', ['required' => true]],
        'answer' => ['Answer', 'textarea', ['required' => true]],
        'sort_order' => ['Sort order', 'number'],
    ]],
];
$ADMIN_MENU = [
    ['Overview', [['index.php', 'Dashboard', 'bi-grid-1x2', 'dashboard']]],
    ['Leads', [['enquiries.php', 'Consultation Enquiries', 'bi-inbox', 'enquiries'], ['subscribers.php', 'Subscribers', 'bi-bell', 'subscribers'], ['newsletter.php', 'Send Newsletter', 'bi-send', 'newsletter']]],
    ['Content', [['content.php', 'Homepage & Branding', 'bi-brush', 'content'], ['manage.php?m=services', 'Services', 'bi-briefcase', 'services'], ['manage.php?m=updates', 'Board Updates', 'bi-megaphone', 'updates'], ['manage.php?m=testimonials', 'Testimonials', 'bi-chat-quote', 'testimonials'], ['manage.php?m=team', 'Team', 'bi-people', 'team'], ['manage.php?m=faqs', 'FAQs', 'bi-question-circle', 'faqs']]],
    ['System', [['settings.php', 'Site Settings', 'bi-gear', 'settings'], ['email-settings.php', 'Email / SMTP', 'bi-envelope-at', 'email'], ['users.php', 'Admin Users', 'bi-person-gear', 'users'], ['profile.php', 'My Profile', 'bi-person-circle', 'profile']]],
];


function admin_badges()
{
    return ['enquiries' => [(int)db_val("SELECT COUNT(*) FROM enquiries WHERE status='new'"), 'new consultation enquiries', 'enquiries.php?status=new']];
}
