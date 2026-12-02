<?php declare(strict_types=1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
$conn = mysqli_connect($host, $user, $pass, $db);

$id = (int) $_GET["id"];

//Retreives the recipe from the database
function retreiveRecipe($conn, $id)
{
    $sql = "SELECT * FROM recipes WHERE recipe_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $recipe = mysqli_fetch_assoc($result);

    return $recipe;
}

$recipe = retreiveRecipe($conn, $id);
if (!$recipe) {
    http_response_code(404);
    exit("Recipe not found.");
}
//Retreives the steps from the database
function retreiveSteps($conn, $id)
{
    $sql = "SELECT * FROM steps WHERE recipe_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $steps = mysqli_fetch_all($result, MYSQLI_ASSOC);

    return $steps;
}

$steps = retreiveSteps($conn, $id);
if (!$steps) {
    http_response_code(404);
    exit("Recipe not found");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($recipe["title"]); ?></title>
    <link rel="normalize" href="css/normalize.css">
    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="recipe-page">
    <main>
        <div class="recipe-title">
            <h1>
                <?php echo htmlspecialchars($recipe["title"]); ?>
            </h1>
            <h2>
                <?php echo htmlspecialchars($recipe["subtitle"]); ?>
            </h2>
        </div>
        <div class="recipe-info">
            <img src="<?php echo htmlspecialchars($recipe["main_image"] ?? ""); ?>"
                alt="<?php echo htmlspecialchars($recipe["title"] ?? ""); ?>">
            <p>
                <?php echo htmlspecialchars($recipe["description"]); ?>
            </p>
            <?php if (!empty($recipe["servings"]) && !empty($recipe["ingredient_count"]) && !empty($recipe["step_count"])) { ?>
                <div class="serving-ingredient-counts">
                    <p>
                        Servings: <?php echo (int) $recipe["servings"]; ?>
                    </p>
                    <p>
                        Ingredients: <?php echo (int) $recipe["ingredient_count"]; ?>
                    </p>
                    <p>
                        Step Count: <?php echo (int) $recipe["step_count"]; ?>
                    </p>
                </div>
            <?php } ?>
            <?php if (!empty($recipe["ingredients_image"])) { ?>
                <div class="ingredients-image">
                    <h3> Ingredients:</h3>
                    <img src="<?php echo htmlspecialchars($recipe["ingredients_image"]); ?>"
                        alt="Ingredients for <?php echo htmlspecialchars($recipe["title"]); ?>">
                </div>
            <?php } ?>
        </div>
        <div class="steps" tabindex="0" role="region" aria-label="Recipe instructions">
            <div class="steps-heading">
                <h2>Instructions</h2>
                <p>Scroll to view all recipe steps &darr;</p>
            </div>
            <?php foreach ($steps as $step) { ?>
                <div class="recipe-step">
                    <h3> Step <?php echo (int) $step["step_number"] ?>:</h3>
                    <?php if (!empty($step["step_title"])) { ?>
                        <h4> <?php echo htmlspecialchars($step["step_title"]); ?></h4>
                    <?php } ?>
                    <p> <?php echo htmlspecialchars($step["instructions"]); ?> </p>
                    <?php if (!empty($step["image"])) { ?>
                        <img src="<?php echo htmlspecialchars($step["image"]); ?>"
                            alt="<?php echo htmlspecialchars($step["step_title"] ?? ""); ?>">
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <div class="button-container">
            <a class="button" href="index.php"> Back to Home </a>
        </div>
    </main>
</body>

</html>