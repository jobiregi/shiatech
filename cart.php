<?php
include 'includes/db.php';
include 'includes/header.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $id = $_POST['id'];
    $_SESSION['cart'][] = $id;
}

$total = 0;
?>

<section class="hero">
<div class="container">
<h1>Your Cart</h1>
</div>
</section>

<section class="container" style="margin-top:60px;">
<?php
if(!empty($_SESSION['cart'])){
foreach($_SESSION['cart'] as $id){
$stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
$stmt->execute([$id]);
$product = $stmt->fetch();
$total += $product['price'];
?>

<div class="card">
<h3><?= $product['name'] ?></h3>
<p>Ksh <?= number_format($product['price']) ?></p>
</div>

<?php } ?>

<h2>Total: Ksh <?= number_format($total) ?></h2>
<a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>

<?php } else { ?>
<p>Cart is empty.</p>
<?php } ?>
</section>

<?php include 'includes/footer.php'; ?>