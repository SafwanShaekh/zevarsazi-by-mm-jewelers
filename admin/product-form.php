<?php
require_once __DIR__ . '/includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
$gallery = [];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        set_flash('Product not found.', 'error');
        header('Location: products');
        exit;
    }
    $galleryStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC');
    $galleryStmt->execute([$id]);
    $gallery = $galleryStmt->fetchAll();
}

$errors = [];

function handle_upload($fieldName) {
    $uploadDir = __DIR__ . '/../uploads/products/';
    return handle_secure_image_upload($_FILES[$fieldName] ?? null, $uploadDir, 'uploads/products/', 'p_');
}

/** Generates a random, guaranteed-unique SKU like ZS-7F3K9A. */
function generate_unique_sku($pdo) {
    $check = $pdo->prepare('SELECT id FROM products WHERE sku = ?');
    do {
        $sku = 'ZS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $check->execute([$sku]);
    } while ($check->fetch());
    return $sku;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name       = trim($_POST['name'] ?? '');
    $sku        = $id ? $product['sku'] : generate_unique_sku($pdo);
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $typeId     = (int)($_POST['type_id'] ?? 0) ?: null;
    $price      = (($_POST['price'] ?? '') !== '') ? (float)$_POST['price'] : null;
    $salePrice  = (($_POST['sale_price'] ?? '') !== '') ? (float)$_POST['sale_price'] : null;
    $showPrice  = isset($_POST['show_price']) ? 1 : 0;
    $shortDesc  = trim($_POST['short_description'] ?? '');
    $desc       = trim($_POST['description'] ?? '');
    $isHot      = isset($_POST['is_hot']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $status     = isset($_POST['status']) ? 1 : 0;
    $karat      = in_array($_POST['karat'] ?? '', ['24K', '22K', '21K'], true) ? $_POST['karat'] : null;
    $weight     = mb_substr(trim($_POST['weight'] ?? ''), 0, 60) ?: null;
    $stones     = mb_substr(trim($_POST['stones'] ?? ''), 0, 255) ?: null;
    $audience   = in_array($_POST['audience'] ?? '', ['women', 'men', 'unisex'], true) ? $_POST['audience'] : 'women';
    $isBridal   = isset($_POST['is_bridal']) ? 1 : 0;
    $metaTitle  = mb_substr(trim($_POST['meta_title'] ?? ''), 0, 70) ?: null;
    $metaDesc   = mb_substr(trim($_POST['meta_description'] ?? ''), 0, 170) ?: null;

    if ($name === '') $errors[] = 'Product name is required.';

    $mainImageResult  = handle_upload('main_image');
    $hoverImageResult = handle_upload('hover_image');
    if ($mainImageResult && isset($mainImageResult['error']))  $errors[] = 'Main image: ' . $mainImageResult['error'];
    if ($hoverImageResult && isset($hoverImageResult['error'])) $errors[] = 'Hover image: ' . $hoverImageResult['error'];

    if (!empty($errors)) {
        // The form will be shown again, so don't keep images uploaded in this attempt.
        delete_upload($mainImageResult['path'] ?? null);
        delete_upload($hoverImageResult['path'] ?? null);
    }

    if (empty($errors)) {
        $slugBase = slugify($name);
        $slug = $slugBase;
        // ensure unique slug
        $check = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id != ?');
        $i = 1;
        do {
            $check->execute([$slug, $id ?: 0]);
            if ($check->fetch()) {
                $slug = $slugBase . '-' . (++$i);
            } else {
                break;
            }
        } while (true);

        $mainImagePath  = $mainImageResult['path']  ?? ($product['main_image'] ?? null);
        $hoverImagePath = $hoverImageResult['path'] ?? ($product['hover_image'] ?? null);

        if ($id) {
            $sql = 'UPDATE products SET name=?, slug=?, sku=?, category_id=?, type_id=?, karat=?, weight=?, stones=?, audience=?, is_bridal=?, price=?, sale_price=?, show_price=?, short_description=?, description=?, meta_title=?, meta_description=?, main_image=?, hover_image=?, is_hot=?, is_featured=?, status=? WHERE id=?';
            $pdo->prepare($sql)->execute([
                $name, $slug, $sku, $categoryId, $typeId, $karat, $weight, $stones, $audience, $isBridal, $price, $salePrice, $showPrice,
                $shortDesc, $desc, $metaTitle, $metaDesc, $mainImagePath, $hoverImagePath, $isHot, $isFeatured, $status, $id
            ]);
            $productId = $id;

            // Remove the old files when an image was replaced (unless still used by the other slot).
            if (isset($mainImageResult['path']) && $product['main_image'] !== $hoverImagePath) {
                delete_upload($product['main_image']);
            }
            if (isset($hoverImageResult['path']) && $product['hover_image'] !== $mainImagePath) {
                delete_upload($product['hover_image']);
            }
            set_flash('Product updated successfully.');
        } else {
            $sql = 'INSERT INTO products (name, slug, sku, category_id, type_id, karat, weight, stones, audience, is_bridal, price, sale_price, show_price, short_description, description, meta_title, meta_description, main_image, hover_image, is_hot, is_featured, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
            $pdo->prepare($sql)->execute([
                $name, $slug, $sku, $categoryId, $typeId, $karat, $weight, $stones, $audience, $isBridal, $price, $salePrice, $showPrice,
                $shortDesc, $desc, $metaTitle, $metaDesc, $mainImagePath, $hoverImagePath, $isHot, $isFeatured, $status
            ]);
            $productId = (int)$pdo->lastInsertId();
            set_flash('Product added successfully.');
        }

        // ---- Gallery: handle new uploads ----
        if (!empty($_FILES['gallery']['name'][0])) {
            $uploadDir = __DIR__ . '/../uploads/products/';
            foreach ($_FILES['gallery']['name'] as $idx => $gname) {
                $galleryFile = [
                    'name'     => $_FILES['gallery']['name'][$idx],
                    'type'     => $_FILES['gallery']['type'][$idx],
                    'tmp_name' => $_FILES['gallery']['tmp_name'][$idx],
                    'error'    => $_FILES['gallery']['error'][$idx],
                    'size'     => $_FILES['gallery']['size'][$idx],
                ];
                $result = handle_secure_image_upload($galleryFile, $uploadDir, 'uploads/products/', 'g_');
                if ($result && isset($result['path'])) {
                    $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)')
                        ->execute([$productId, $result['path'], $idx]);
                }
                // Invalid gallery files are silently skipped (consistent with prior behavior).
            }
        }

        // ---- Gallery: handle deletions ----
        if (!empty($_POST['delete_gallery'])) {
            foreach ($_POST['delete_gallery'] as $gid) {
                $gid = (int)$gid;
                $g = $pdo->prepare('SELECT image_path FROM product_images WHERE id = ? AND product_id = ?');
                $g->execute([$gid, $productId]);
                if ($row = $g->fetch()) {
                    delete_upload($row['image_path']);
                    $pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([$gid]);
                }
            }
        }

        header('Location: product-form?id=' . $productId);
        exit;
    }
}

$categories = get_categories();
$types      = get_types();

// Values shown in the form: what was just submitted (if saving failed),
// otherwise the saved product, otherwise defaults for a new product.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'name'              => $name,
        'category_id'       => $categoryId,
        'type_id'           => $typeId,
        'price'             => $_POST['price'] ?? '',
        'sale_price'        => $_POST['sale_price'] ?? '',
        'show_price'        => $showPrice,
        'short_description' => $shortDesc,
        'description'       => $desc,
        'is_hot'            => $isHot,
        'is_featured'       => $isFeatured,
        'status'            => $status,
        'karat'             => $karat,
        'weight'            => $weight,
        'stones'            => $stones,
        'audience'          => $audience,
        'is_bridal'         => $isBridal,
        'meta_title'        => $metaTitle,
        'meta_description'  => $metaDesc,
    ];
} elseif ($product) {
    $form = $product;
} else {
    $form = [
        'name' => '', 'category_id' => null, 'type_id' => null, 'price' => '', 'sale_price' => '',
        'show_price' => 1, 'short_description' => '', 'description' => '',
        'is_hot' => 0, 'is_featured' => 0, 'status' => 1,
        'karat' => null, 'weight' => '', 'stones' => '', 'audience' => 'women', 'is_bridal' => 0,
        'meta_title' => '', 'meta_description' => '',
    ];
}

$admin_page_title = $product ? 'Edit Product' : 'Add New Product';
$admin_active = 'products';
require __DIR__ . '/includes/header.php';
?>

<?php if (!empty($errors)): ?>
	<div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
		<i class="ri-error-warning-line fs-5 lh-1"></i>
		<div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div>
	</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
	<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

	<div class="row">
		<!-- Main column -->
		<div class="col-lg-8">
			<div class="card">
				<div class="card-header"><h2 class="card-title">Basic Information</h2></div>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-8">
							<label class="form-label" for="pf-name">Product Name <span class="text-danger">*</span></label>
							<input type="text" id="pf-name" name="name" class="form-control" required value="<?php echo e($form['name']); ?>" placeholder="e.g. 22K Gold Bridal Jhumka – Ruby &amp; Pearl">
							<div class="form-text">Describe the piece the way customers search: karat, material, item and style. The page address is made from the name.</div>
						</div>
						<div class="col-md-4">
							<label class="form-label" for="pf-sku">SKU (auto-generated)</label>
							<input type="text" id="pf-sku" class="form-control" value="<?php echo $product ? e($product['sku']) : 'Generated on save'; ?>" disabled>
						</div>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="card-title">Description</h2></div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="pf-short">Short Description</label>
						<textarea id="pf-short" name="short_description" rows="3" class="form-control"><?php echo e($form['short_description']); ?></textarea>
						<div class="form-text">Shown on the shop listing and at the top of the product page.</div>
					</div>
					<div>
						<label class="form-label" for="pf-desc">Full Description</label>
						<textarea id="pf-desc" name="description" rows="6" class="form-control"><?php echo e($form['description']); ?></textarea>
						<div class="form-text">Shown in the Description tab of the product page.</div>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="card-title">Jewellery Details</h2></div>
				<div class="card-body">
					<div class="row g-3">
						<div class="col-md-4">
							<label class="form-label" for="pf-karat">Karat</label>
							<select id="pf-karat" name="karat" class="form-select">
								<option value="">— Not specified —</option>
								<?php foreach (['24K', '22K', '21K'] as $k): ?>
									<option value="<?php echo $k; ?>" <?php echo ($form['karat'] ?? '') === $k ? 'selected' : ''; ?>><?php echo $k; ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-4">
							<label class="form-label" for="pf-weight">Approx. Weight</label>
							<input type="text" id="pf-weight" name="weight" class="form-control" maxlength="60" value="<?php echo e($form['weight'] ?? ''); ?>" placeholder="e.g. 12 g, or 2.5 tola">
						</div>
						<div class="col-md-4">
							<label class="form-label" for="pf-audience">Made For</label>
							<select id="pf-audience" name="audience" class="form-select">
								<?php foreach (['women' => 'Women', 'men' => 'Men', 'unisex' => 'Women & Men'] as $val => $label): ?>
									<option value="<?php echo $val; ?>" <?php echo ($form['audience'] ?? 'women') === $val ? 'selected' : ''; ?>><?php echo $label; ?></option>
								<?php endforeach; ?>
							</select>
							<div class="form-text">"Men" and "Women &amp; Men" products appear on the Men's Jewellery page.</div>
						</div>
						<div class="col-12">
							<label class="form-label" for="pf-stones">Stones / Diamonds</label>
							<input type="text" id="pf-stones" name="stones" class="form-control" maxlength="255" value="<?php echo e($form['stones'] ?? ''); ?>" placeholder="e.g. Natural diamonds (certified), rubies and pearls">
						</div>
					</div>
					<div class="form-text mt-2">These details appear in a table on the product page. Shoppers often search for designs "with weight", so fill them in where you can.</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="card-title">Search Engine Listing (optional)</h2></div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="pf-mt">SEO Title</label>
						<input type="text" id="pf-mt" name="meta_title" class="form-control" maxlength="70" value="<?php echo e($form['meta_title'] ?? ''); ?>">
						<div class="form-text">Leave empty to use "Product Name | ZevarSazi". Aim for 50–60 characters.</div>
					</div>
					<div>
						<label class="form-label" for="pf-md">SEO Description</label>
						<textarea id="pf-md" name="meta_description" rows="2" class="form-control" maxlength="170"><?php echo e($form['meta_description'] ?? ''); ?></textarea>
						<div class="form-text">Leave empty to use the short description. Aim for 140–155 characters.</div>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="card-title">Images</h2></div>
				<div class="card-body">
					<div class="row g-3 mb-3">
						<div class="col-md-6">
							<label class="form-label" for="pf-main">Main Image</label>
							<?php if (!empty($product['main_image'])): ?>
								<div class="mb-2"><img src="../<?php echo e($product['main_image']); ?>" class="thumb-preview" alt="Current main image"></div>
							<?php endif; ?>
							<input type="file" id="pf-main" name="main_image" accept=".jpg,.jpeg,.png,.webp" class="form-control">
						</div>
						<div class="col-md-6">
							<label class="form-label" for="pf-hover">Hover Image</label>
							<?php if (!empty($product['hover_image'])): ?>
								<div class="mb-2"><img src="../<?php echo e($product['hover_image']); ?>" class="thumb-preview" alt="Current hover image"></div>
							<?php endif; ?>
							<input type="file" id="pf-hover" name="hover_image" accept=".jpg,.jpeg,.png,.webp" class="form-control">
							<div class="form-text">Shown when a shopper hovers over the product in the shop grid.</div>
						</div>
					</div>

					<label class="form-label" for="pf-gallery">Gallery Images</label>
					<?php if (!empty($gallery)): ?>
						<div class="gallery-grid mb-3">
							<?php foreach ($gallery as $g): ?>
								<div class="gallery-tile">
									<img src="../<?php echo e($g['image_path']); ?>" alt="Gallery image">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="delete_gallery[]" value="<?php echo (int)$g['id']; ?>" id="gal-<?php echo (int)$g['id']; ?>">
										<label class="form-check-label" for="gal-<?php echo (int)$g['id']; ?>">Remove</label>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<input type="file" id="pf-gallery" name="gallery[]" accept=".jpg,.jpeg,.png,.webp" class="form-control" multiple>
					<div class="form-text">Additional photos shown on the product page. You can select several at once. JPG, PNG or WEBP, max 5 MB each.</div>
				</div>
			</div>
		</div>

		<!-- Side column -->
		<div class="col-lg-4">
			<div class="card">
				<div class="card-header"><h2 class="card-title">Organize</h2></div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="pf-cat">Category</label>
						<select id="pf-cat" name="category_id" class="form-select">
							<option value="">— None —</option>
							<?php foreach ($categories as $cat): ?>
								<option value="<?php echo (int)$cat['id']; ?>" <?php echo ($form['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if (empty($categories)): ?><div class="form-text">No categories yet — <a href="categories">add one</a>.</div><?php endif; ?>
					</div>
					<div>
						<label class="form-label" for="pf-type">Material (Type)</label>
						<select id="pf-type" name="type_id" class="form-select">
							<option value="">— None —</option>
							<?php foreach ($types as $tp): ?>
								<option value="<?php echo (int)$tp['id']; ?>" <?php echo ($form['type_id'] == $tp['id']) ? 'selected' : ''; ?>><?php echo e($tp['name']); ?></option>
							<?php endforeach; ?>
						</select>
						<?php if (empty($types)): ?><div class="form-text">No materials yet — <a href="types">add one</a>.</div><?php endif; ?>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="card-title">Pricing</h2></div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="pf-price">Regular Price</label>
						<input type="number" step="0.01" id="pf-price" name="price" class="form-control" value="<?php echo e($form['price']); ?>">
					</div>
					<div class="mb-3">
						<label class="form-label" for="pf-sale">Sale Price <span class="text-muted fw-normal">(optional)</span></label>
						<input type="number" step="0.01" id="pf-sale" name="sale_price" class="form-control" value="<?php echo e($form['sale_price']); ?>">
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="show_price" value="1" id="pf-show-price" <?php echo ($form['show_price']) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="pf-show-price">Show price on website</label>
					</div>
					<div class="form-text">When off, the website shows "Contact Us to Inquire Price".</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="card-title">Status &amp; Labels</h2></div>
				<div class="card-body option-list">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="status" value="1" id="pf-status" <?php echo ($form['status']) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="pf-status">Active (visible on website)</label>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="is_bridal" value="1" id="pf-bridal" <?php echo (!empty($form['is_bridal'])) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="pf-bridal">Bridal piece (show on the Bridal Jewellery page)</label>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="is_hot" value="1" id="pf-hot" <?php echo (!empty($form['is_hot'])) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="pf-hot">Show "Hot" badge</label>
					</div>
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="is_featured" value="1" id="pf-featured" <?php echo (!empty($form['is_featured'])) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="pf-featured">Show in homepage "Trending Products"</label>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-body d-flex gap-2">
					<button type="submit" class="btn btn-primary flex-grow-1"><i class="ri-save-3-line align-bottom me-1"></i><?php echo $product ? 'Update Product' : 'Add Product'; ?></button>
					<a href="products" class="btn btn-light">Cancel</a>
				</div>
			</div>
		</div>
	</div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
