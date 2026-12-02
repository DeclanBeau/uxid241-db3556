<?php declare(strict_types=1);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);
if (!isset($_SESSION["user_id"])) {
  header("Location: login.php");
  exit;
}
//ChatGPT suggested CSRF token for added security, to prevent another site from accessing and deleting recipes through a logged-in administrator's browser
if (!isset($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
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
  <link rel="stylesheet" href="css/normalize.css">
  <link rel="stylesheet" href="css/styles.css">
</head>

<body class="admin-page">
  <main class="admin-container">
    <div class="admin-heading">
      <h1>All Recipes</h1>
      <div class="admin-navigation">
        <a class="button" href="create.php">Create a Recipe</a>
        <a class="button" href="logout.php">Logout</a>
      </div>
    </div>

    <div class="admin-list">
      <?php while ($recipe = mysqli_fetch_assoc($result)) { ?>
        <div class="admin-recipes">
          <h2 class="admin-recipe-title">
            <?php echo htmlspecialchars($recipe["title"]); ?>
          </h2>
          <a class="button admin-edit" href="edit.php?id=<?php echo (int) $recipe["recipe_id"]; ?>"> Edit</a>
          <form class="admin-delete-form" action="delete.php" method="post"
            onsubmit="return confirm('Are you sure you want to delete this recipe?');">
            <input type="hidden" name="recipe_id" value="<?php echo (int) $recipe["recipe_id"]; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">
            <button class="button admin-delete" type="submit">Delete</button>
          </form>
        </div>
      <?php } ?>
    </div>

    <div class="admin-footer">
      <a class="button" href="index.php">Back to Home</a>
    </div>
  </main>
</body>

</html>