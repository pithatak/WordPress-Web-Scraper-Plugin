<!-- product-form.php -->
<h1>Скрепнінг работа для сайта <a href="https://www.dashumiaocoin.com" target="_blank">https://www.dashumiaocoin.com</a></h1>
<?php
if (isset($message))
    echo '<div class="alert alert-success"><strong>Получилось! </strong>' . $message . '</div>';
if (isset($error_message))
    echo '<div class="alert alert-danger"><strong>Помилка! </strong>' . $error_message . '</div>';
?>
<form method="post" action="">
    <!-- Кнопка для отправки всех данных сразу -->
    <div>
        <label for="product_name">Силка на сайт:</label><br>
        <input style="width: 30%;padding: 2px;margin: 5px 0;" type="text" id="link" name="link" value="<?php echo $url; ?>">
        <button class="button button-blue" style="display:block;" type="submit" name="submit_link">Найти на сайті продукти</button>
    </div>
    <div  class="product-block">
        <?php if (isset($products) && !empty($products)): ?>
            <div class="update-sections" style="display: flex; gap: 20px; margin-top: 20px;">
                <div class="price-update-section" style="flex: 1;">
                    <label for="new_price">Новая цена для всех продуктов:</label><br>
                    <input style="width: 200px;padding: 2px;margin: 5px 0;" type="number" id="new_price" placeholder="Введите новую цену">
                    <button type="button" id="apply_price" class="button button-primary" style="display:block;">Применить ко всем продуктам</button>
                </div>
                <div class="category-update-section" style="flex: 1;">
                    <label for="new_category">Изменить категорию для всех продуктов:</label><br>
                    <select id="category_select" style="width: 200px;padding: 2px;margin: 5px 0;">
                        <?php foreach ($categories as $key => $category): ?>
                            <option value="<?php echo $category->name; ?>"><?php echo $category->name; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="apply_category" class="button button-primary" style="display:block;">Применить ко всем продуктам</button>
                </div>
            </div>

            <h2 class="alert alert-success" style="text-align: center;">
                Удалось получить <strong><?php echo count($products); ?> продуктів</strong><br>
                <button type="submit" name="submit_all_products" class="button button-primary">Добавить всі продукти</button>
            </h2>

            <?php foreach ($products as $index => $product): ?>
                <div class="product-form"  id="<?php echo $index; ?>">
                    <a href="#" class="close" id="<?php echo $index; ?>"></a>
                    <div>
                        <label for="product_name">Названіє продукта:</label><br>
                        <input style="width: 100%" type="text" name="products[<?php echo $index; ?>][name]" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                    </div>
                    <div>
                        <label for="product_price">Цена:</label><br>
                        <input style="width: 100%; border-radius: 4px" class="product-price" name="products[<?php echo $index; ?>][price]" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                    </div>
                    <div>
                        <label for="product_category">Категория:</label><br>
                        <select style="width: 100%" class="product-category" name="products[<?php echo $index; ?>][category]" required>
                            <?php foreach ($categories as $key => $category): ?>
                                <option value="<?php echo $category->name; ?>"><?php echo $category->name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mini-img-list">

                        <ul class="viewimg" id="goodsimagelist">
                            <?php foreach ($product['images_url'] as $imageIndex => $image): ?>
                                <li>
                                    <img class="mini-image" src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>"/>
                                    <input type="hidden" name="products[<?php echo $index; ?>][images_url][<?php echo $imageIndex; ?>]" value="<?php echo htmlspecialchars($image); ?>">
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="main-image">
                        <img src="<?php echo htmlspecialchars($product['images_url'][0]); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>"/>
                        <input type="hidden" value="<?php echo htmlspecialchars($product['images_url'][0]); ?>">
                    </div>
                    <div id="enlarged-image-container" class="enlarged-image-container">
                        <img id="enlarged-image" class="enlarged-image" src="" alt="">
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</form>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Получаем ссылку на кнопку и поле с новой ценой
        const applyPriceButton = document.getElementById('apply_price');
        const newPriceInput = document.getElementById('new_price');



        applyPriceButton.addEventListener('click', function() {
            // Получаем введённое значение новой цены
            const newPrice = parseFloat(newPriceInput.value);

            // Проверка, является ли введённое значение числом и больше ли оно 0
            if (isNaN(newPrice) || newPrice <= 0) {
                alert('Введите корректную цену больше 0');
                return;
            }

            // Обновляем все поля с классом 'product-price'
            const priceInputs = document.querySelectorAll('.product-price');
            priceInputs.forEach(function(input) {
                input.value = newPrice;
            });
        });

        const applyCategoryButton = document.getElementById('apply_category');
        const newCategorySelect = document.getElementById('category_select');

        applyCategoryButton.addEventListener('click', function() {
            // Получаем выбранное значение из выпадающего списка
            const selectedCategory = newCategorySelect.value;

            // Проверка, выбрана ли категория
            if (!selectedCategory) {
                alert('Пожалуйста, выберите категорию');
                return;
            }

            // Обновляем все поля с классом 'product-category'
            const categoryInputs = document.querySelectorAll('.product-category');
            categoryInputs.forEach(function(select) {
                select.value = selectedCategory; // Устанавливаем выбранную категорию
            });
        });
    });

    //удалить продукт
    $('a.close').on('click', function(e) {
        e.preventDefault(); // Предотвращаем переход по ссылке

        let parentDiv = $(this).closest('.product-form'); // Находим родительский контейнер

        // Показываем подтверждающее окно
        let isConfirmed = confirm("Удалить продукт?");
        if (isConfirmed) {
            parentDiv.remove(); // Удаляем товар, если нажата "Да"
        }
    });

    //приблизить картінку
    document.addEventListener("DOMContentLoaded", function() {
        const images = document.querySelectorAll(".main-image img");
        const enlargedImageContainer = document.getElementById("enlarged-image-container");
        const enlargedImage = document.getElementById("enlarged-image");

        images.forEach(image => {
            image.addEventListener("mouseenter", function(event) {
                enlargedImage.setAttribute("src", this.getAttribute("src"));
                enlargedImageContainer.style.display = "block";
            });

            image.addEventListener("mousemove", function(event) {
                const offsetX = 5; // Отступ справа
                const offsetY = 5; // Отступ снизу

                const imgWidth = 500; // Ширина увеличенной картинки
                const imgHeight = 600; // Высота увеличенной картинки
                const screenWidth = window.innerWidth;
                const screenHeight = window.innerHeight;

                let posX = event.pageX + offsetX;
                let posY = event.pageY + offsetY;

                // Если картинка выходит за правый край экрана, двигаем влево
                if (posX + imgWidth > screenWidth) {
                    posX = event.pageX - imgWidth - offsetX;
                }

                // Если картинка выходит за нижний край экрана, двигаем вверх
                if (posY + imgHeight > screenHeight) {
                    posY = event.pageY - imgHeight - offsetY;
                }

                enlargedImageContainer.style.left = posX + "px";
                enlargedImageContainer.style.top = posY + "px";
            });

            image.addEventListener("mouseleave", function() {
                enlargedImageContainer.style.display = "none";
            });
        });
    });

    $('.mini-img-list').on('click', '.mini-image', function() {
        let newSrc = $(this).attr('src'); // Получаем ссылку на кликнутую картинку
        let productContainer = $(this).closest('.product-form'); // Определяем родительский контейнер товара
        productContainer.find('.main-image img').attr('src', newSrc); // Обновляем главную картинку внутри этого товара
    });
</script>
