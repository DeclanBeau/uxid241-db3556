<?php declare(strict_types=1);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

function createRecipe($conn, $title, $subtitle, $description, $category)
{

    $sql = "INSERT INTO recipes (title, subtitle, description, category)
            VALUES (?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $title,
        $description,
        $category
    );

    mysqli_stmt_execute($stmt);

    $recipe_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);

    return mysqli_insert_id($conn);
}

function createSteps($conn, $recipe_id, $steps)
{
    $sql = "INSERT INTO steps (recipe_id, step_number, instruction) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    foreach ($steps as $index => $step) {
        $step = trim($step);
        if ($step === "") {
            continue;
        }

        $step_number = $index + 1;

        mysqli_stmt_bind_param($stmt, "iis", $recipe_id, $step_number, $step);

        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $subtitle = trim($_POST["subtitle"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");

    if ($title !== "" && $description !== "" && $category !== "") {
        $recipe_id = createRecipe($conn, $title, $subtitle, $description, $category);
        createSteps($conn, $recipe_id, $steps);
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Create Recipes </title>
    <link rel="normalize" href="css/normalize.css">
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>
    <h1> Create a Recipe </h1>
    <div class="button-container">
        <a class="button" href="logout.php">Logout </a>
    </div>

    <!-- Form written by ChatGPT -->
    <form action="create.php" method="POST" enctype="multipart/form-data">

        <label for="title">Recipe Title*</label>
        <input type="text" name="title" id="title" required>

        <label for="title">Recipe Subtitle</label>
        <input type="text" name="subtitle" id="subtitle">


        <label for="description">Description*</label>
        <textarea name="description" id="description" required></textarea>

        <label for="category">Category*</label>
        <select name="category" id="category" required>
            <option value="">Select a category</option>
            <option value="">Chicken</option>
            <option value="">Beef</option>
            <option value="">Pork</option>
            <option value="">Fish & Seafood</option>
            <option value="">Vegetarian</option>
        </select>


        <fieldset>
            <legend>Recipe Steps</legend>

            <?php for ($i = 1; $i <= 6; $i++) { ?>

                <label for="step_<?php echo $i; ?>">
                    Step <?php echo $i; ?>
                </label>

                <textarea name="steps[]" id="step_<?php echo $i; ?>"></textarea>

            <?php } ?>

        </fieldset>

        <label for="main_image">Recipe Image</label>
        <input type="file" name="main_image" id="main_image" accept=".jpg,.jpeg,.png,.webp" required>

        <button type="submit" name="create_recipe">
            Create Recipe
        </button>
    </form>
    <!--- End of ChatGPT written form -->

    
    <div class="button-container">
        <p><a class="button" href="index.php"> Back to Home</a></p>
    </div>
</body>

</html>