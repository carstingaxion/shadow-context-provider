# Shadow Context Provider

**Contributors:**      carstenbach & WordPress Telex  
**Tags:**              block, context, provider, query, taxonomy  
**Tested up to:**      6.8  
**Stable tag:**        0.1.0  
**License:**           GPLv2 or later  
**License URI:**       https://www.gnu.org/licenses/gpl-2.0.html  

A context provider block that enables cross-context querying between posts and terms.

## Description

The Shadow Context Provider block bridges the gap between post and term contexts in WordPress. It allows core/query blocks to work inside term archives and core/term-query blocks to work inside post contexts through intelligent context inheritance.

### Prerequisites: Shadow Relationships

This block assumes that a plugin or theme has already established custom one-to-one relationships between posts and terms through meta fields. For example:

* A product linked to a featured category via `_featured_in_category` post meta
* An event linked to a location via `_event_location_term` post meta
* An author linked to a topic tag via `_primary_topic_tag` post meta
* A portfolio item linked to a client category via taxonomy assignment

The Shadow Context Provider block does not create these relationships. It provides the infrastructure to expose them to WordPress's block context system.

**Important:** Shadow relationships are one-to-one. Each post can have one shadow term, and each term can have one shadow post.

### How It Works

The block leverages WordPress's post type supports system with a custom 'shadow_context' support. This support configuration acts as a bridge between your existing meta-based relationships and the block editor's context system.

**Post Type Support Registration:**

You register bidirectional shadow relationships for a post type using `add_post_type_support()`. The configuration maps a taxonomy to a callback that retrieves the related term ID from post meta, and the same post type to a callback that retrieves the related post ID from term meta:

```php
add_post_type_support(
    'product',
    'shadow_context',
    array(
        // From product post → to product_cat term
        'product_cat' => function( $post_id ) {
            // Your existing meta field that links products to categories
            return get_post_meta( $post_id, '_featured_in_category', true );
        },
        // From product_cat term → to product post
        'product' => function( $term_id ) {
            // Your existing meta field that links categories to products
            return get_term_meta( $term_id, '_featured_product_id', true );
        },
    )
);
```

This creates a bidirectional shadow relationship:
- When viewing a product post, the block provides the related category term context
- When viewing a category term, the block provides the related product post context

The block reads these support declarations and provides the appropriate context to nested query blocks.

**In Post Context:**

* Provides taxonomy and term_id context to nested blocks
* Enables core/term-query blocks to inherit the shadow term context
* Retrieves the single shadow term ID using your registered callback

**In Term Context:**

* Provides post_type and post_id context to nested blocks
* Enables core/query blocks to inherit the shadow post context
* Retrieves the single shadow post ID using your registered callback

### Technical Features

* Zero-footprint rendering - no visual output on frontend
* Automatic context detection and resolution
* No UI configuration required
* Compatible with core query and term-query blocks

### Setup Requirements

**Step 1: Ensure Relationships Exist**

Verify that your plugin or theme has already created the one-to-one post-term relationships through meta fields, custom tables, or other means.

**Step 2: Register Bidirectional Post Type Support**

Tell the block how to retrieve both directions of the shadow relationship:

```php
add_post_type_support(
    'your_post_type',
    'shadow_context',
    array(
        // Post → Term direction
        'your_taxonomy' => function( $post_id ) {
            // Return term ID from your existing data structure
            return get_post_meta( $post_id, '_shadow_term_id', true );
        },
        // Term → Post direction (same post type)
        'your_post_type' => function( $term_id ) {
            // Return post ID from your existing data structure
            return get_term_meta( $term_id, '_shadow_post_id', true );
        },
    )
);
```

## Installation

1. Upload the plugin files to `/wp-content/plugins/shadow-context-provider/` or install via the WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen
3. Ensure your plugin/theme has established one-to-one post-term relationships through meta or other means
4. Register bidirectional shadow context support for your post types using `add_post_type_support()`
5. Add the "Shadow Context Provider" block to posts or term templates
6. Insert core/query or core/term-query blocks inside with context inheritance enabled

## Use Cases

<details>
<summary>Product Categories with Featured Products</summary>

Display a featured product inside each product category archive.

**Existing Relationship:**

Your e-commerce plugin stores a featured product ID in category meta (`_featured_product_id`) and a featured category ID in product meta (`_featured_in_category`).

**Shadow Context Setup:**

```php
// Bidirectional product ↔ category relationship
add_post_type_support(
    'product',
    'shadow_context',
    array(
        // Product → Category
        'product_cat' => function( $post_id ) {
            return get_post_meta( $post_id, '_featured_in_category', true );
        },
        // Category → Product
        'product' => function( $term_id ) {
            return get_term_meta( $term_id, '_featured_product_id', true );
        },
    )
);
```

**Usage:**

1. Edit your product category template
2. Add the Shadow Context Provider block
3. Inside it, add a core/query block
4. The query block inherits the featured product context from the term
5. Displays the featured product for that category

</details>

<details>
<summary>Author Profiles with Primary Topic Tag</summary>

Display a primary topic tag on author profile pages based on author's specialty.

**Existing Relationship:**

Your author management plugin stores a primary topic tag ID in author profile meta (`_primary_topic_tag`) and featured author ID in topic meta (`_featured_author_id`).

**Shadow Context Setup:**

```php
// Bidirectional author profile ↔ topic tag relationship
add_post_type_support(
    'author_profile',
    'shadow_context',
    array(
        // Author → Topic
        'topic_tag' => function( $post_id ) {
            return get_post_meta( $post_id, '_primary_topic_tag', true );
        },
        // Topic → Author
        'author_profile' => function( $term_id ) {
            return get_term_meta( $term_id, '_featured_author_id', true );
        },
    )
);
```

**Usage:**

1. Edit an author profile post
2. Add the Shadow Context Provider block
3. Inside it, add a core/term-query block
4. The term-query inherits the topic tag context
5. Displays the primary topic for that author

</details>

<details>
<summary>Event Series with Primary Location</summary>

Connect event posts to a primary location for geographic context.

**Existing Relationship:**

Your events plugin stores a location term ID in event meta (`_event_location_term`) and the next upcoming event ID in location meta (`_next_event_id`).

**Shadow Context Setup:**

```php
// Bidirectional event ↔ location relationship
add_post_type_support(
    'event',
    'shadow_context',
    array(
        // Event → Location
        'event_location' => function( $post_id ) {
            return get_post_meta( $post_id, '_event_location_term', true );
        },
        // Location → Event
        'event' => function( $term_id ) {
            return get_term_meta( $term_id, '_next_event_id', true );
        },
    )
);
```

**Usage:**

1. On event location archive pages, add Shadow Context Provider
2. Inside it, add a core/query block to show the next event
3. On single event pages, add Shadow Context Provider
4. Inside it, add a core/term-query block to show the event location

</details>

<details>
<summary>Portfolio Projects with Primary Client</summary>

Link each portfolio project to a primary client category.

**Existing Relationship:**

Your portfolio plugin uses standard taxonomy assignments and stores a featured project ID in category meta.

**Shadow Context Setup:**

```php
// Bidirectional portfolio ↔ client category relationship
add_post_type_support(
    'portfolio',
    'shadow_context',
    array(
        // Portfolio → Client Category
        'client_category' => function( $post_id ) {
            $terms = get_the_terms( $post_id, 'client_category' );
            return ! empty( $terms ) && ! is_wp_error( $terms ) ? $terms[0]->term_id : 0;
        },
        // Client Category → Portfolio
        'portfolio' => function( $term_id ) {
            return get_term_meta( $term_id, '_featured_project_id', true );
        },
    )
);
```

**Usage:**

1. On portfolio single pages, show the primary client category
2. On client category archives, show the featured portfolio item
3. Both directions work seamlessly with the same shadow context configuration

</details>

<details>
<summary>Course Lessons with Primary Module</summary>

Organize course lessons into modules with bidirectional navigation.

**Existing Relationship:**

Your LMS plugin stores module term IDs in lesson meta (`_lesson_module_id`) and the first lesson ID in module meta (`_first_lesson_id`).

**Shadow Context Setup:**

```php
// Bidirectional lesson ↔ module relationship
add_post_type_support(
    'lesson',
    'shadow_context',
    array(
        // Lesson → Module
        'course_module' => function( $post_id ) {
            return get_post_meta( $post_id, '_lesson_module_id', true );
        },
        // Module → Lesson
        'lesson' => function( $term_id ) {
            return get_term_meta( $term_id, '_first_lesson_id', true );
        },
    )
);
```

**Usage:**

1. On lesson pages, show the parent module
2. On module archive pages, show the first lesson or module overview
3. Create seamless course navigation with minimal code

</details>

## Frequently Asked Questions

### What does this block do?

It creates a transparent context boundary that allows query blocks to inherit context from one-to-one shadow relationships between posts and terms. This enables complex content relationships without custom development.

### Does the block create relationships between posts and terms?

No. The block assumes one-to-one relationships already exist in your site's data structure (meta fields, custom tables, etc.). It provides the infrastructure to expose these relationships to the block context system.

### What is the post type support for?

The post type support registration (`add_post_type_support()`) tells the block how to retrieve both directions of a shadow relationship from your existing data structure. It bridges your custom relationships with WordPress's block context system.

### Does the block have any settings?

No. The block has no UI configuration. It automatically detects the current context and provides the appropriate shadow context based on your post type support configuration.

### How do I set up shadow relationships?

Use `add_post_type_support()` with 'shadow_context' as the feature name, providing callbacks for both directions: taxonomy name (post→term) and post type name (term→post).

### Can I have multiple shadow relationships per post?

No. Shadow relationships are one-to-one. Each post has a single shadow term, and each term has a single shadow post. If you need to link to multiple items, you'll need to use a different pattern or create separate relationship structures.

### Does this affect performance?

No. The block renders with zero visual footprint and minimal overhead. Context resolution happens during render with efficient meta queries. The callbacks you provide control the performance characteristics.

### Can I use this with custom query blocks?

Yes. Any block that uses WordPress's block context system can inherit the shadow context. This includes custom blocks that use `usesContext` in their block.json.

### What happens if shadow context is not configured?

The block displays a warning in the editor and renders without providing any context. Nested blocks will work normally but won't inherit the shadow context.

### Can I nest Shadow Context Provider blocks?

Yes. Context providers can be nested, and each level can provide different context values. Inner providers take precedence over outer ones.

## Changelog

### 0.1.0
* Initial functional release
* One-to-one post-to-term context bridging
* One-to-one term-to-post context bridging
* Zero-footprint rendering with BEM conventions
* Automatic context detection and resolution
* InnerBlocks support for nested queries
* Editor-only support detection notices
* PHPStan level 9 compliance
* Singleton pattern implementation
* Proper CSS nesting