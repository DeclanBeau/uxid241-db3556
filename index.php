<?php declare(strict_types=1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require "config.php";
require "config-production.php";
$conn = mysqli_connect($host, $user, $pass, $db);


function post_value(string $key): string
{
    return trim($_POST[$key] ?? ' ');
}

$name_err = "";
$name = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = post_value("name");
    if (empty($_POST["name"])) {
        $name_err = "Name is required";
    }
}

//Limit recipes to 12 a page
$recipes_per_page = 12;


//Getting searches and categories
$allowed_categories = [
    "Chicken",
    "Beef",
    "Pork",
    "Fish & Seafood",
    "Turkey",
    "Vegetarian"
];
$search = $_GET["search"] ?? "";
$search = is_string($search) ? trim($search) : "";
$category = ($_GET["category"] ?? []);

//Serverside Validation
if (!is_array($category)) {
    $category = [];
}
$category = array_values(array_filter($category, function ($value) use ($allowed_categories) {
    return in_array($value, $allowed_categories, true);
}));
$conditions = [];
$params = [];
$types = "";

if ($search !== '') {
    $search_term = "%" . $search . "%";
    $conditions[] = "(title LIKE ? OR subtitle LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if (!empty($category)) {
    $placeholders = implode(",", array_fill(0, count($category), "?"));
    $conditions[] = "category IN ($placeholders)";
    $params = array_merge($params, $category);
    $types .= str_repeat("s", count($category));
}

$where = "";

echo $where;


if (!empty($conditions)) {
    $where = " WHERE " . implode(" AND ", $conditions);
}

//Get page number from URL
$page = isset($_GET["page"]) ? (int) $_GET["page"] : 1;

if ($page < 1) {
    $page = 1;
}
//Check if there's a search, and count all recipes. If there is a search, gather all recipes with terms matching the search

//Counting Recipes
$count_sql = "SELECT COUNT(*) AS total FROM recipes" . $where;
$count_stmt = mysqli_prepare($conn, $count_sql);

if (!empty($params)) {
    mysqli_stmt_bind_param(
        $count_stmt,
        $types,
        ...$params
    );
}

mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$count_row = mysqli_fetch_assoc($count_result);
$total_recipes = $count_row["total"];
$total_pages = ceil($total_recipes / $recipes_per_page);

//Prevents users from reaching out of reach page numbers
if ($page > $total_pages && $total_pages > 0) {
    $page = (int) $total_pages;
}

//Where current page starts
$offset = ($page - 1) * $recipes_per_page;

//Getting Recipes From Database -- Condensed by ChatGPT
$sql = "SELECT * FROM recipes" . $where . "
        ORDER BY recipe_id
        LIMIT ? OFFSET ?";

$recipe_stmt = mysqli_prepare($conn, $sql);

$recipe_types = $types . "ii";

$recipe_params = array_merge(
    $params,
    [$recipes_per_page, $offset]
);

mysqli_stmt_bind_param(
    $recipe_stmt,
    $recipe_types,
    ...$recipe_params
);

mysqli_stmt_execute($recipe_stmt);

$result = mysqli_stmt_get_result($recipe_stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="normalize" href="css/normalize.css">
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>
    <header class="home-header">
        <h1>IDM232 Cookbook</h1>
        <a class="button" href="login.php">Admin Login</a>
    </header>
    <main>
        <?php

        ?>
        <form class="search-form" method="get" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <input type="text" name="search" placeholder="Search recipes"
                value="<?php echo htmlspecialchars($_GET["search"] ?? ""); ?>">
            <button type="submit">
                Search
            </button>
            <a class="button-small" href="index.php">Clear Filters</a>

            <details class="filter-menu" <?php echo !empty($category) ? "open" : ""; ?>>
                <summary>Filter Recipes </summary>
                <div class="filter-options">
                    <label>
                        <input type="checkbox" name="category[]" value="Chicken" <?php if (in_array("Chicken", $category, true)) {
                            echo "checked";
                        } ?>>
                        Chicken
                    </label>
                    <label>
                        <input type="checkbox" name="category[]" value="Beef" <?php if (in_array("Beef", $category, true)) {
                            echo "checked";
                        } ?>>
                        Beef
                    </label>
                    <label>
                        <input type="checkbox" name="category[]" value="Pork" <?php if (in_array("Pork", $category, true)) {
                            echo "checked";
                        } ?>>
                        Pork
                    </label>
                    <label>
                        <input type="checkbox" name="category[]" value="Fish &amp; Seafood" <?php if (in_array("Fish & Seafood", $category, true)) {
                            echo "checked";
                        } ?>>
                        Fish &amp; Seafood
                    </label>
                    <label>
                        <input type="checkbox" name="category[]" value="Turkey" <?php if (in_array("Turkey", $category, true)) {
                            echo "checked";
                        } ?>>
                        Turkey
                    </label>
                    <label>
                        <input type="checkbox" name="category[]" value="Vegetarian" <?php if (in_array("Vegetarian", $category, true)) {
                            echo "checked";
                        } ?>>
                        Vegetarian
                    </label>
                </div>
            </details>
        </form>
        <!-- Handles building the cards with images, loops through the database to build it -->
        <?php if ($total_recipes == 0) {
            // Handles user search returning no results ?>
            <div class="no=results">
                <h2> No recipes found</h2>
                <p>Take another look at your search &amp; selected categories.</p>
                <a class="button" href="index.php">Clear Filters</a>
            </div>
        <?php } ?>

        <div class="cards">
            <?php while ($recipe = mysqli_fetch_assoc($result)) { ?>
                <div class="card">
                    <div class="card-image">
                        <img src="<?php echo htmlspecialchars($recipe["main_image"] ?? ""); ?>"
                            alt="<?php echo htmlspecialchars($recipe["title"] ?? ""); ?> ">
                    </div>
                    <div class="card-content">
                        <h3>
                            <?php echo htmlspecialchars($recipe["title"]); ?>
                        </h3>
                        <h4>
                            <?php echo htmlspecialchars($recipe["subtitle"]); ?>
                        </h4>
                        <div class="button-container">
                            <a class="button" href="recipe.php?id=<?php echo (int) $recipe["recipe_id"]; ?>"> View Recipe
                            </a>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) {
                $query = http_build_query([
                    "search" => $search,
                    "category" => $category,
                    "page" => $i
                ])
                    ?>
                <a <?php if ($i == $page) { ?> class="active" <?php } ?>
                    href="index.php?<?php echo htmlspecialchars($query); ?>">
                    <?php echo $i; ?>
                </a>
            <?php } ?>
        </div>
    </main>
</body>

</html>