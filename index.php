<?php
require 'config.php';

// MESSAGE / PRESERVE OLD INPUTS
$msg = '';
$old_name = $old_price = $old_quantity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    // sanitize + cast
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);

    $old_name = htmlspecialchars($name, ENT_QUOTES);
    $old_price = htmlspecialchars($_POST['price'], ENT_QUOTES);
    $old_quantity = htmlspecialchars($_POST['quantity'], ENT_QUOTES);

    $errors = [];
    if ($name === '') $errors[] = "Product name is required.";
    if ($price < 0) $errors[] = "Price must be 0 or greater.";
    if ($quantity < 0) $errors[] = "Quantity must be 0 or greater.";

    if (empty($errors)) {
        // Prepared statement to avoid SQL injection
        $stmt = $conn->prepare("INSERT INTO products (name, price, quantity) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sdi", $name, $price, $quantity); // s = string, d = double, i = int
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: index.php?msg=added");
                exit;
            } else {
                $msg = "Insert failed: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $msg = "Prepare failed: " . $conn->error;
        }
    } else {
        $msg = implode("<br>", $errors);
    }
}

// Fetch all products
$products = [];
$res = $conn->query("SELECT * FROM products ORDER BY id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $products[] = $row;
    }
    $res->free();
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $msg = "Product added successfully.";
    if ($_GET['msg'] === 'updated') $msg = "Product updated successfully.";
    if ($_GET['msg'] === 'deleted') $msg = "Product deleted successfully.";
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Product Cart - CRUD</title>
  <link rel="stylesheet" href="styles.css">
  <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body>
  <header class="topbar">
    <div class="wrap">
      <h1>Product Cart</h1>
      <p class="subtitle">Simple PHP CRUD — green theme</p>
    </div>
  </header>

  <main class="wrap">
    <?php if ($msg): ?>
      <div class="alert"><?= $msg ?></div>
    <?php endif; ?>

    <section class="card">
      <h2>Add product</h2>
      <form method="post" class="form-row" action="index.php">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
          <label>Name</label>
          <input required name="name" value="<?= $old_name ?>" placeholder="Product name">
        </div>
        <div class="form-group">
          <label>Price (e.g. 12.50)</label>
          <input required name="price" type="number" step="0.01" min="0" value="<?= $old_price ?: '0.00' ?>">
        </div>
        <div class="form-group">
          <label>Quantity</label>
          <input required name="quantity" type="number" min="0" value="<?= $old_quantity ?: '1' ?>">
        </div>
        <div class="form-group">
          <button class="btn btn-primary" type="submit">Add product</button>
        </div>
      </form>
    </section>

    <section class="card">
      <h2>Product list</h2>
      <?php if (count($products) === 0): ?>
        <p>No products yet.</p>
      <?php else: ?>
        <table class="product-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Price</th>
              <th>Quantity</th>
              <th>Subtotal</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php $total = 0; ?>
            <?php foreach ($products as $p): ?>
              <?php
                $subtotal = floatval($p['price']) * intval($p['quantity']);
                $total += $subtotal;
              ?>
              <tr>
                <td><?= htmlspecialchars($p['id']) ?></td>
                <td><?= htmlspecialchars($p['name']) ?></td>
                <td><?= number_format($p['price'], 2) ?></td>
                <td><?= (int)$p['quantity'] ?></td>
                <td><?= number_format($subtotal, 2) ?></td>
                <td class="actions">
                  <a class="btn btn-edit" href="edit.php?id=<?= $p['id'] ?>">Edit</a>
                  <a class="btn btn-delete" href="delete.php?id=<?= $p['id'] ?>" onclick="return confirm('Delete this product?');">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="4" style="text-align:right;font-weight:600">Total:</td>
              <td colspan="2" style="font-weight:700"><?= number_format($total, 2) ?></td>
            </tr>
          </tfoot>
        </table>
      <?php endif; ?>
    </section>
  </main>

  <footer class="wrap footer">
    <small>Built with PHP + MySQL — green theme</small>
  </footer>
</body>
</html>
