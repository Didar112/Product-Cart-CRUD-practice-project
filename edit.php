<?php
require 'config.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = intval($_GET['id']);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);

    $errors = [];
    if ($name === '') $errors[] = "Product name is required.";
    if ($price < 0) $errors[] = "Price must be >= 0.";
    if ($quantity < 0) $errors[] = "Quantity must be >= 0.";

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, quantity = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("sdii", $name, $price, $quantity, $id);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: index.php?msg=updated");
                exit;
            } else {
                $msg = "Update failed: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $msg = "Prepare failed: " . $conn->error;
        }
    } else {
        $msg = implode("<br>", $errors);
    }
}

// Fetch current values using prepared SELECT (bind_result method)
$stmt = $conn->prepare("SELECT id, name, price, quantity FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($pid, $pname, $pprice, $pquantity);
if (!$stmt->fetch()) {
    $stmt->close();
    header('Location: index.php');
    exit;
}
$stmt->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit product</title>
  <link rel="stylesheet" href="styles.css">
  <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body>
  <header class="topbar">
    <div class="wrap">
      <h1>Edit Product</h1>
    </div>
  </header>

  <main class="wrap">
    <?php if ($msg): ?>
      <div class="alert"><?= $msg ?></div>
    <?php endif; ?>

    <section class="card">
      <form method="post" class="form-row">
        <div class="form-group">
          <label>Name</label>
          <input name="name" required value="<?= htmlspecialchars($pname, ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label>Price</label>
          <input name="price" type="number" step="0.01" min="0" required value="<?= number_format($pprice, 2) ?>">
        </div>
        <div class="form-group">
          <label>Quantity</label>
          <input name="quantity" type="number" min="0" required value="<?= (int)$pquantity ?>">
        </div>
        <div class="form-group">
          <button class="btn btn-primary" type="submit">Save changes</button>
          <a class="btn" href="index.php">Cancel</a>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
