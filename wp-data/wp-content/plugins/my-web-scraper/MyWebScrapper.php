<?php
/*
Plugin Name: My Web Scraper
Description: Custom plugin for web scraping functionality.
Version: 1.0
Author: Illia P.
*/

// Подключение автозагрузчика Composer
require_once __DIR__ . '/vendor/autoload.php';

use voku\helper\HtmlDomParser;

function my_scraping_function() {
    // Используем HtmlDomParser из библиотеки
    $html = HtmlDomParser::file_get_html('https://example.com');
    // Здесь можно работать с HTML, используя методы библиотеки
}

function my_scraper_menu() {
    add_menu_page(
        'My Web Scraper',               // Заголовок страницы
        'Web Scraper',                  // Текст в меню
        'manage_options',               // Права доступа
        'my-web-scraper',               // Слаг страницы
        'my_scraper_page',              // Функция для отображения контента страницы
        'dashicons-admin-site',         // Иконка в меню (можно выбрать другую)
        20                              // Позиция меню
    );
}
add_action('admin_menu', 'my_scraper_menu');

// Контент страницы скрапинга
function my_scraper_page() {

    $categories = get_terms([
        'taxonomy' => 'product_cat', // Указываем таксономию для продуктов
        'hide_empty' => false // Показывать даже пустые категории
    ]);

    $url = $_POST['link'];

    //добавляем картінки в базу данных
    if (isset($_POST['submit_all_products']) && isset($_POST['products'])) {

        $products = $_POST['products'];
        $user_id = get_current_user_id();
        $date = current_time('mysql');

        foreach ($products as $product) {

            $name = sanitize_text_field($product['name']);
            $description = sanitize_textarea_field($product['description']);
            $price = (float)$product['price'];

            $category_name = sanitize_text_field($product['category']); // Получаем категорию из формы

            // Добавляем продукт в базу данных
            global $wpdb;
            $wpdb->insert(
                'wp_posts', // Подставьте название вашей таблицы
                [
                    'post_title' => $name,
                    'post_content' => $description,
                    'post_author' => $user_id,
                    'post_date' => $date,
                    'post_date_gmt' => $date,
                    'post_type' => 'product',
                    'post_status' => 'publish',
                    'post_name' => sanitize_title($name)
                ]
            );

            // Получаем ID только что добавленного продукта
            $product_id = $wpdb->insert_id;
            flush_rewrite_rules();

            // Добавляем цену в wp_postmeta
            $product_price = number_format((float)$product['price'], 2, '.', '');
            add_post_meta($product_id, '_regular_price', $product_price);
            add_post_meta($product_id, '_price', $product_price);
            add_post_meta($product_id, '_sku', 'custom-' . $product_id);
            add_post_meta($product_id, '_visibility', 'visible');
            add_post_meta($product_id, '_stock_status', 'instock');
            add_post_meta($product_id, 'total_sales', '0');
            add_post_meta($product_id, '_manage_stock', 'no');
            add_post_meta($product_id, '_downloadable', 'no');
            add_post_meta($product_id, '_virtual', 'no');
            add_post_meta($product_id, '_featured', 'no');

            // Добавляем категорию к продукту
            if (!empty($category_name)) {
                // Создаём или получаем ID категории
                $category_id = wp_insert_term($category_name, 'product_cat');

                // Проверка на ошибки (если категория уже существует)
                if (is_wp_error($category_id)) {
                    $term = get_term_by('name', $category_name, 'product_cat');
                    $category_id = $term->term_id;
                } else {
                    $category_id = $category_id['term_id'];
                }

                // Прикрепляем категорию к продукту
                wp_set_post_terms($product_id, [$category_id], 'product_cat');
            }

            // Добавляем изображение
            add_product_image($product_id, $product['images_url'], $product['name']);
        }

        $message = "Всі продукти добавлені в базу даних!";

    }

    if (isset($_POST['submit_link']) && isset($_POST['link'])) {
    //        $url = 'https://www.dashumiaocoin.com/WWII-Soviet-Tanks-c1851.html';

        $data = getProductsFromLink($url);
        if(is_array($data)){
            $products = $data;
        }else if(is_string($data)){
            $error_message = $data;
        }
    }

    include 'views/product-form.php';
}

function getProductsFromLink(string $url) {

    if(empty($url)){

        return 'Пуста ссилка';
    }
    try {
        $html = HtmlDomParser::file_get_html($url);

    }catch(Exception $e){
        return 'Неправильна силка';
    }

    // Ищем все элементы с классом .product-item
    $product_elements = $html->findMulti('ul.common_pro_list1 li');

    if (!$product_elements) {

        return "Не получилось найти продукти на сторінці.";
    }

    $products = array();

    // Перебираем каждый найденный продукт и выводим данные
    foreach ($product_elements as $product) {
        $class_attr = $product->getAttribute('class');
        if (empty($class_attr) || $class_attr === 'none') {

            $product_name = $product->findOne('div.pro_content a')->text ?? 'Без названия';
            $product_price = $product->findOne('div.price')->text ?? 'Цена не указана';

            $product_price = str_replace('US$ ', '', $product_price);

            $lilkToImage = $product->findOne('a.pic')->getAttribute('href') ?? '';
            $productHTML = HtmlDomParser::file_get_html('https://www.dashumiaocoin.com' . $lilkToImage);
            $product_html_element = $productHTML->findMulti('div#body_box');
            $images =  $product_html_element->findMultiOrFalse("ul.viewimg li[data_id='0'] img");

            $images_url = array();
            foreach ($images as $image){
                $tempUrl = $image->getAttribute('src') ?? '';
                $images_url[] = preg_replace(
                    '/(\.jpg)\?.*/',
                    '$1?x-oss-process=image/quality,Q_90/auto-orient,1/resize,m_lfit,w_600,h_900/format,webp',
                    $tempUrl
                );
            }

            $products[] = [
                'name' => $product_name,
                'price' => $product_price,
                'images_url' => $images_url
            ];

        }
    }

    return $products;
}

function add_product_image($product_id, $images_url, $filename)
{
    $upload_dir = wp_upload_dir();
    $gallery_images = []; // Массив ID вложений для галереи

    foreach ($images_url as $key => $image_url) {

        // Загружаем данные изображения
        $image_data = file_get_contents($image_url);
        $image_info = getimagesizefromstring($image_data);
        $mime_type = $image_info['mime'];
        $extension = image_type_to_extension($image_info[2]);

        // Очистка имени файла от недопустимых символов
        $sanitized_filename = sanitize_file_name($filename . $key) . $extension;

        // Формируем путь к файлу
        $file = $upload_dir['path'] . '/' . $sanitized_filename;

        // Сохраняем изображение
        file_put_contents($file, $image_data);

        // Проверка типа файла
        $wp_filetype = wp_check_filetype($sanitized_filename, null);
        $attachment = [
            'post_mime_type' => $wp_filetype['type'],
            'post_title'     => pathinfo($sanitized_filename, PATHINFO_FILENAME),
            'post_content'   => '',
            'post_status'    => 'inherit'
        ];

        $attach_id = wp_insert_attachment($attachment, $file, $product_id);

        // Создание метаданных и обновление вложения
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attach_data = wp_generate_attachment_metadata($attach_id, $file);
        wp_update_attachment_metadata($attach_id, $attach_data);

        // Устанавливаем первое изображение как миниатюру товара
        if ($key === 0) {
            set_post_thumbnail($product_id, $attach_id);
        } else {
            // Добавляем остальные картинки в галерею
            $gallery_images[] = $attach_id;
        }
    }

    // Если есть дополнительные изображения, сохраняем их в галерею товара
    if (!empty($gallery_images)) {
        update_post_meta($product_id, '_product_image_gallery', implode(',', $gallery_images));
    }
}



function my_custom_styles() {
    // Подключаем файл стилей
    $custom_css_path = 'css/custom-style.css';
    wp_register_style(
        'my-custom-style',
        plugin_dir_url(__FILE__) . $custom_css_path,
        array(),                // зависимости (если нет - пустой массив)
        filemtime(plugin_dir_path(__FILE__) . $custom_css_path) // версия для предотвращения кеширования
    );
    wp_enqueue_style('my-custom-style');
}

add_action('admin_enqueue_scripts', 'my_custom_styles');

function displayOneProduct() {
    $url = 'https://www.dashumiaocoin.com/WWII-Soviet-Tanks-c1851.html';

    // Загружаем HTML контент
    $html = HtmlDomParser::file_get_html($url);

    if ($html) {

        // Найдите нужные элементы, используя селекторы. Например:

        // Заголовок продукта
        $product_name = $html->findOne('div.pro_content a')->text;

        // Цена продукта
        $product_price = $html->findOne('div.price')->text;

        // Изображение продукта
        $product_image = $html->findOne('a.pic img')->getAttribute('src');

        // Отображаем данные на странице
        $output = '<div class="scraped-product">';
        $output .= '<h2>' . esc_html($product_name) . '</h2>';
        $output .= '<img src="' . esc_url($product_image) . '" alt="' . esc_attr($product_name) . '" />';
        $output .= '<p>Цена: ' . esc_html($product_price) . '</p>';
        $output .= '</div>';
//        echo $output;

        return $output;
    }
}

function addProduct() {
    // Обработка отправки формы
    if (isset($_POST['submit_product'])) {
        // Получаем данные из полей формы
        $product_name = sanitize_text_field($_POST['product_name']);
        $product_description = sanitize_textarea_field($_POST['product_description']);
        $product_price = floatval($_POST['product_price']);

        // Создаем новый продукт в таблице wp_posts
        $new_product = array(
            'post_title'    => $product_name,
            'post_content'  => $product_description,
            'post_status'   => 'publish', // Можно использовать 'draft' для черновика
            'post_type'     => 'product',
        );

        $product_id = wp_insert_post($new_product);

        if (!is_wp_error($product_id)) {
            // Устанавливаем цену продукта
            update_post_meta($product_id, '_regular_price', $product_price);
            update_post_meta($product_id, '_price', $product_price);

            echo "<p>Продукт успешно добавлен!</p>";
        } else {
            echo "<p>Ошибка при добавлении продукта.</p>";
        }
    }
}