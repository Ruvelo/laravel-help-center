<?php

declare(strict_types=1);

// Every string the help center's public pages show. Publish with
// `php artisan vendor:publish --tag=help-center-lang` and copy en/ to your
// locale to translate it.

return [
    'layout' => [
        'search_articles' => 'Search articles…',
        'search_label' => 'Search the help center',
        'suggested' => 'Suggested articles',
        'nav' => 'Help center',
        'view_help_center' => 'View help center',
        'manage' => 'Manage',
        'powered_by' => 'Powered by <a href="https://github.com/Ruvelo/laravel-help-center">Laravel Help Center</a> by Ruvelo',
        'breadcrumbs' => 'Breadcrumbs',
        'on_this_page' => 'On this page',
        'updated' => 'Updated',
        'draft' => 'Draft',
        'edit' => 'Edit',
        'from_the_wiki' => 'From the wiki',
    ],

    'home' => [
        'description' => 'Answers, guides and how-tos from the :name.',
        'headline' => 'How can we help?',
        'intro' => 'Search the help center, or browse by topic below.',
        'search_placeholder' => 'Search for answers…',
        'popular_hint' => 'Popular:',
        'topics' => 'Browse by topic',
        'no_articles' => 'There are no articles yet.',
        'create_category' => '<a href=":url">Create a category</a>, then write the first article.',
        'check_back' => 'Check back soon.',
        'articles' => '{0} :count articles|{1} :count article|[2,*] :count articles',
        'pages' => '{0} :count pages|{1} :count page|[2,*] :count pages',
        'popular' => 'Popular articles',
    ],

    'category' => [
        'description' => 'Articles about :topic in the :name.',
        'new_article' => 'New article here',
        'empty' => 'No articles here yet.',
    ],

    'article' => [
        'draft_notice' => 'Draft: only editors can see this',
        'empty' => 'This article is empty.',
        'related' => 'Related articles',
    ],

    'wiki' => [
        'view_in_wiki' => 'View in the wiki',
        'empty' => 'This page is empty.',
        'more_in' => 'More in :category',
    ],

    'search' => [
        'title' => 'Search',
        'title_for' => 'Search: :query',
        'results_for' => 'Results for “:query”',
        'count' => '{0} :count articles|{1} :count article|[2,*] :count articles',
        'type' => 'Type a question or a few words in the search box above.',
        'nothing' => 'No articles match “:query”. Try fewer or different words, or browse the topics on the left.',
        'suggest_empty' => 'No articles match yet. Press Enter to search everything.',
        'suggest_all' => 'See all results for “:query”',
    ],

    'menu' => [
        'browse' => 'Browse articles',
        'label' => 'Articles by category',
        'empty' => 'No articles yet.',
    ],

    'contact' => [
        'title' => 'Still need help?',
        'button' => 'Contact us',
        'text' => 'Our support team usually answers within one working day.',
    ],

    'widget' => [
        'empty' => 'No articles yet.',
        'visit' => 'Visit the help center',
        'all_in' => 'All :topic articles',
        'more' => 'More results',
    ],

    'feedback' => [
        'question' => [
            'article' => 'Was this article helpful?',
            'page' => 'Was this page helpful?',
        ],
        'yes' => 'Yes',
        'no' => 'No',
        'glad' => 'Thanks! Glad it helped.',
        'sorry' => 'Sorry about that. What were you looking for?',
        'tell_us' => 'Tell us what was missing or unclear',
        'optional' => '(optional)',
        'placeholder' => 'I wanted to know how to…',
        'send' => 'Send feedback',
        'done' => [
            'article' => 'Thanks for telling us. We\'ll use it to improve this article.',
            'page' => 'Thanks for telling us. We\'ll use it to improve this page.',
        ],
        'honeypot' => 'Leave this empty',
        'what_were_you_looking_for' => 'Thanks for telling us. What were you looking for?',
        'thanks' => 'Thanks for your feedback.',
    ],
];
