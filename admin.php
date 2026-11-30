<?php declare(strict_types=1);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);

if (!isset($_SESSION["user_id"])) {
  header("Location: login.php");
  exit;
}

$sql = "SELECT * FROM recipes ORDER BY title";
$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title> View All Recipes </title>
  <link rel="normalize" href="css/normalize.css">
  <link rel="stylesheet" href="css/styles.css">
</head>

<body>
  <h1> All Recipes </h1>
  <div class="button-container">
    <a class="button" href="create.php">Create a Recipe</a>
  </div>
  <div class="button-container">
    <a class="button" href="logout.php">Logout </a>
  </div>
  <?php while ($recipe = mysqli_fetch_assoc($result)) { ?>
    <div class="admin-recipes">
      <h2>
        <?php echo htmlspecialchars($recipe["title"]); ?>
      </h2>
      <a href="edit.php"> Edit </a>
      <a href="delete.php"> Delete </a>
    </div>
  <?php } ?>
  <div class="button-container">
    <p><a class="button" href="index.php"> Back to Home</a></p>
  </div>
</body>

</html>