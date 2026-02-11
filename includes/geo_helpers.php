<?php
/**
 * GEO (Generative Engine Optimization) Helper Functions
 * Optimizes content for AI models like Google's Gemini
 */

/**
 * Generate structured data for articles with E-E-A-T signals
 */
function generate_article_schema($article, $author_bio = null, $last_updated = null) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "Article",
        "headline" => $article['title'],
        "description" => $article['meta_description'] ?? $article['excerpt'] ?? '',
        "image" => $article['image_url'] ?? '',
        "datePublished" => $article['published_date'],
        "dateModified" => $last_updated ?? $article['updated_date'] ?? $article['published_date'],
        "author" => [
            "@type" => "Person",
            "name" => $article['author'],
            "url" => isset($author_bio['url']) ? $author_bio['url'] : null
        ],
        "publisher" => [
            "@type" => "Organization",
            "name" => SITE_NAME,
            "logo" => [
                "@type" => "ImageObject",
                "url" => base_url('assets/images/logo.png')
            ]
        ],
        "mainEntityOfPage" => [
            "@type" => "WebPage",
            "@id" => base_url('blog/' . $article['slug'])
        ]
    ];

    // Add author bio if available
    if ($author_bio && isset($author_bio['bio'])) {
        $schema['author']['description'] = $author_bio['bio'];
        if (isset($author_bio['credentials'])) {
            $schema['author']['jobTitle'] = $author_bio['credentials'];
        }
    }

    // Add article body if available
    if (isset($article['content'])) {
        $schema['articleBody'] = strip_tags($article['content']);
    }

    // Add tags as keywords
    if (!empty($article['tags'])) {
        $schema['keywords'] = $article['tags'];
    }

    return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate structured data for products with reviews and ratings
 */
function generate_product_schema($product, $reviews = [], $variants = []) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "Product",
        "name" => $product['name'],
        "description" => $product['description'] ?? '',
        "image" => $product['image_url'] ?? '',
        "sku" => $product['id'],
        "brand" => [
            "@type" => "Brand",
            "name" => SITE_NAME
        ],
        "offers" => [
            "@type" => "Offer",
            "priceCurrency" => "USD",
            "price" => $product['price'],
            "availability" => $product['stock'] > 0 ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
            "url" => base_url('product/' . $product['slug'])
        ]
    ];

    // Add variants if available
    if (!empty($variants)) {
        $schema['offers']['hasMerchantReturnPolicy'] = [
            "@type" => "MerchantReturnPolicy",
            "applicableCountry" => "US",
            "returnPolicyCategory" => "https://schema.org/MerchantReturnFiniteReturnWindow",
            "merchantReturnDays" => 30
        ];
    }

    // Add reviews and ratings
    if (!empty($reviews)) {
        $total_rating = 0;
        $review_count = count($reviews);
        
        foreach ($reviews as $review) {
            $total_rating += $review['rating'];
        }
        
        $average_rating = $review_count > 0 ? $total_rating / $review_count : 0;
        
        $schema['aggregateRating'] = [
            "@type" => "AggregateRating",
            "ratingValue" => number_format($average_rating, 1),
            "reviewCount" => $review_count,
            "bestRating" => "5",
            "worstRating" => "1"
        ];

        // Add individual reviews
        $schema['review'] = [];
        foreach (array_slice($reviews, 0, 5) as $review) { // Limit to 5 reviews
            $schema['review'][] = [
                "@type" => "Review",
                "reviewRating" => [
                    "@type" => "Rating",
                    "ratingValue" => $review['rating'],
                    "bestRating" => "5"
                ],
                "author" => [
                    "@type" => "Person",
                    "name" => $review['user']['username'] ?? 'Anonymous'
                ],
                "reviewBody" => $review['comment'] ?? '',
                "datePublished" => $review['created_at']
            ];
        }
    }

    return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate FAQ schema for Q&A content
 */
function generate_faq_schema($faqs) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "FAQPage",
        "mainEntity" => []
    ];

    foreach ($faqs as $faq) {
        $schema['mainEntity'][] = [
            "@type" => "Question",
            "name" => $faq['question'],
            "acceptedAnswer" => [
                "@type" => "Answer",
                "text" => $faq['answer']
            ]
        ];
    }

    return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate HowTo schema for step-by-step guides
 */
function generate_howto_schema($howto) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "HowTo",
        "name" => $howto['title'],
        "description" => $howto['description'] ?? '',
        "image" => $howto['image'] ?? '',
        "totalTime" => $howto['duration'] ?? '',
        "estimatedCost" => [
            "@type" => "MonetaryAmount",
            "currency" => "USD",
            "value" => $howto['cost'] ?? '0'
        ],
        "step" => []
    ];

    foreach ($howto['steps'] as $index => $step) {
        $schema['step'][] = [
            "@type" => "HowToStep",
            "position" => $index + 1,
            "name" => $step['title'],
            "text" => $step['description'],
            "image" => $step['image'] ?? null
        ];
    }

    return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate author bio with E-E-A-T signals
 */
function generate_author_bio_schema($author) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "Person",
        "name" => $author['name'],
        "description" => $author['bio'] ?? '',
        "url" => $author['url'] ?? '',
        "jobTitle" => $author['title'] ?? '',
        "worksFor" => [
            "@type" => "Organization",
            "name" => SITE_NAME
        ]
    ];

    if (isset($author['credentials'])) {
        $schema['hasCredential'] = $author['credentials'];
    }

    if (isset($author['expertise'])) {
        $schema['knowsAbout'] = $author['expertise'];
    }

    return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate breadcrumb schema
 */
function generate_breadcrumb_schema($breadcrumbs) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "BreadcrumbList",
        "itemListElement" => []
    ];

    foreach ($breadcrumbs as $index => $crumb) {
        $schema['itemListElement'][] = [
            "@type" => "ListItem",
            "position" => $index + 1,
            "name" => $crumb['name'],
            "item" => $crumb['url']
        ];
    }

    return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate meaningful alt text for images
 */
function generate_alt_text($image_context, $product_name = null, $design_name = null) {
    $alt_text = '';
    
    if ($image_context === 'product') {
        $alt_text = $product_name ? "{$product_name} - Custom clothing design" : "Custom clothing product";
    } elseif ($image_context === 'design') {
        $alt_text = $design_name ? "Custom design: {$design_name}" : "Custom clothing design preview";
    } elseif ($image_context === 'user') {
        $alt_text = "User profile picture";
    } elseif ($image_context === 'blog') {
        $alt_text = "Blog post featured image";
    } else {
        $alt_text = "Image";
    }
    
    return htmlspecialchars($alt_text);
}

/**
 * Format content for AI comprehension with answer-first approach
 */
function format_content_for_ai($content, $question = null) {
    $formatted = '';
    
    // If there's a specific question, put the answer first
    if ($question) {
        $formatted .= "<p class='ai-answer-first'>";
        $formatted .= htmlspecialchars($question) . " ";
        $formatted .= htmlspecialchars($content);
        $formatted .= "</p>";
    } else {
        // Break content into short paragraphs for better AI parsing
        $paragraphs = explode("\n\n", $content);
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if (!empty($paragraph)) {
                $formatted .= "<p>" . htmlspecialchars($paragraph) . "</p>";
            }
        }
    }
    
    return $formatted;
}

/**
 * Generate clean, canonical URLs
 */
function generate_canonical_url($path, $params = []) {
    $base_url = base_url($path);
    
    // Only add essential parameters
    $essential_params = [];
    if (isset($params['category']) && !empty($params['category'])) {
        $essential_params['category'] = $params['category'];
    }
    if (isset($params['tag']) && !empty($params['tag'])) {
        $essential_params['tag'] = $params['tag'];
    }
    
    if (!empty($essential_params)) {
        $base_url .= '?' . http_build_query($essential_params);
    }
    
    return $base_url;
}

/**
 * Add E-E-A-T signals to content
 */
function add_eat_signals($content_type, $data) {
    $signals = [];
    
    switch ($content_type) {
        case 'blog':
            $signals['author'] = $data['author'] ?? 'Expert Team';
            $signals['published_date'] = $data['published_date'] ?? date('Y-m-d');
            $signals['last_updated'] = $data['updated_date'] ?? $data['published_date'] ?? date('Y-m-d');
            $signals['expertise'] = $data['category'] ?? 'Custom Clothing Design';
            break;
            
        case 'product':
            $signals['brand'] = SITE_NAME;
            $signals['quality_marks'] = ['Premium Materials', 'Professional Printing'];
            $signals['customer_reviews'] = $data['review_count'] ?? 0;
            $signals['satisfaction_rate'] = $data['satisfaction_rate'] ?? '98%';
            break;
            
        case 'design':
            $signals['designer'] = $data['designer'] ?? 'Professional Designer';
            $signals['design_quality'] = 'High-Resolution Design';
            $signals['print_ready'] = 'Print-Ready Format';
            break;
    }
    
    return $signals;
}

/**
 * Generate structured content with proper heading hierarchy
 */
function generate_structured_content($title, $sections) {
    $content = "<h1>" . htmlspecialchars($title) . "</h1>\n";
    
    foreach ($sections as $index => $section) {
        $h2_id = 'section-' . ($index + 1);
        $content .= "<h2 id='{$h2_id}'>" . htmlspecialchars($section['title']) . "</h2>\n";
        
        if (isset($section['content'])) {
            $content .= "<p>" . htmlspecialchars($section['content']) . "</p>\n";
        }
        
        if (isset($section['subsections'])) {
            foreach ($section['subsections'] as $sub_index => $subsection) {
                $h3_id = $h2_id . '-sub-' . ($sub_index + 1);
                $content .= "<h3 id='{$h3_id}'>" . htmlspecialchars($subsection['title']) . "</h3>\n";
                $content .= "<p>" . htmlspecialchars($subsection['content']) . "</p>\n";
            }
        }
    }
    
    return $content;
}

/**
 * Generate list content for better AI comprehension
 */
function generate_list_content($items, $list_type = 'ul') {
    $content = "<{$list_type}>\n";
    
    foreach ($items as $item) {
        $content .= "<li>" . htmlspecialchars($item) . "</li>\n";
    }
    
    $content .= "</{$list_type}>\n";
    
    return $content;
}

/**
 * Add last updated date to content for freshness signals
 */
function add_last_updated_signal($content, $last_updated = null) {
    $date = $last_updated ?? date('Y-m-d');
    $signal = "<div class='last-updated' style='font-size: 0.9em; color: #666; margin-top: 1rem;'>";
    $signal .= "<i class='bi bi-clock'></i> Last updated: " . date('F j, Y', strtotime($date));
    $signal .= "</div>";
    
    return $content . $signal;
}

/**
 * Generate author credentials for E-E-A-T
 */
function generate_author_credentials($author_data) {
    $credentials = "<div class='author-credentials' style='background: #f8f9fa; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
    $credentials .= "<h4>About the Author</h4>";
    $credentials .= "<p><strong>" . htmlspecialchars($author_data['name']) . "</strong></p>";
    
    if (isset($author_data['title'])) {
        $credentials .= "<p><em>" . htmlspecialchars($author_data['title']) . "</em></p>";
    }
    
    if (isset($author_data['bio'])) {
        $credentials .= "<p>" . htmlspecialchars($author_data['bio']) . "</p>";
    }
    
    if (isset($author_data['expertise'])) {
        $credentials .= "<p><strong>Expertise:</strong> " . htmlspecialchars($author_data['expertise']) . "</p>";
    }
    
    $credentials .= "</div>";
    
    return $credentials;
} 