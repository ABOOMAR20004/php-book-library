<?php
session_start();

// Core data and helper functions.
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION["books"])) {
    $_SESSION["books"] = [
        [
            "id" => 1,
            "title" => "Clean Code",
            "author" => "Robert Martin",
            "genre" => "Technology",
            "year" => 2008,
            "pages" => 464,
            "image_url" => "",
        ],
        [
            "id" => 2,
            "title" => "A Brief History of Time",
            "author" => "Stephen Hawking",
            "genre" => "Science",
            "year" => 1988,
            "pages" => 256,
            "image_url" => "",
        ],
        [
            "id" => 3,
            "title" => "The Diary of a Young Girl",
            "author" => "Anne Frank",
            "genre" => "Biography",
            "year" => 1947,
            "pages" => 283,
            "image_url" => "",
        ],
    ];
}

$books = $_SESSION["books"];
$errors = [];
$successMessage = "";
$currentYear = (int) date("Y");
$submittedData = [
    "id" => "",
    "title" => "",
    "author" => "",
    "genre" => "",
    "year" => "",
    "pages" => "",
    "image_url" => "",
];
$isEditMode = false;
$editingBookId = null;

function clean_input($value)
{
    return htmlspecialchars(trim((string) $value), ENT_QUOTES, "UTF-8");
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8", false);
}

function text_length($value)
{
    if (function_exists("mb_strlen")) {
        return mb_strlen($value);
    }

    return strlen($value);
}

function find_book_index($books, $id)
{
    foreach ($books as $index => $book) {
        if ((int) $book["id"] === (int) $id) {
            return $index;
        }
    }

    return null;
}

function next_book_id($books)
{
    $largestId = 0;

    foreach ($books as $book) {
        if ((int) $book["id"] > $largestId) {
            $largestId = (int) $book["id"];
        }
    }

    return $largestId + 1;
}

function make_sort_link($column, $label, $activeSort, $activeDirection, $searchTerm)
{
    $nextDirection = ($activeSort === $column && $activeDirection === "asc") ? "desc" : "asc";
    $query = ["sort" => $column, "dir" => $nextDirection];

    if ($searchTerm !== "") {
        $query["search"] = $searchTerm;
    }

    $arrow = "";
    if ($activeSort === $column) {
        $arrow = $activeDirection === "asc" ? " ▲" : " ▼";
    }

    return '<a class="link-dark text-decoration-none" href="index.php?' . e(http_build_query($query)) . '">' . e($label . $arrow) . '</a>';
}

if (isset($_SESSION["success"])) {
    $successMessage = $_SESSION["success"];
    unset($_SESSION["success"]);
}

// Form processing.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = clean_input($_POST["action"] ?? "save");

    if ($action === "delete") {
        $deleteId = clean_input($_POST["delete_id"] ?? "");

        if (ctype_digit($deleteId)) {
            $books = array_filter($books, function ($book) use ($deleteId) {
                return (int) $book["id"] !== (int) $deleteId;
            });
            $books = array_values($books);
            $_SESSION["books"] = $books;
            $_SESSION["success"] = "Book deleted successfully.";
        }

        header("Location: index.php");
        exit;
    }

    $submittedData = [
        "id" => clean_input($_POST["id"] ?? ""),
        "title" => clean_input($_POST["title"] ?? ""),
        "author" => clean_input($_POST["author"] ?? ""),
        "genre" => clean_input($_POST["genre"] ?? ""),
        "year" => clean_input($_POST["year"] ?? ""),
        "pages" => clean_input($_POST["pages"] ?? ""),
        "image_url" => clean_input($_POST["image_url"] ?? ""),
    ];

    $isEditMode = $action === "update";
    $editingBookId = ctype_digit($submittedData["id"]) ? (int) $submittedData["id"] : null;

    if ($submittedData["title"] === "") {
        $errors["title"] = "Title is required.";
    } elseif (text_length($submittedData["title"]) < 3 || text_length($submittedData["title"]) > 120) {
        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    if ($submittedData["author"] === "") {
        $errors["author"] = "Author is required.";
    } else {
        $authorWords = preg_split("/\s+/", trim($submittedData["author"]), -1, PREG_SPLIT_NO_EMPTY);
        if (count($authorWords) < 2) {
            $errors["author"] = "Author must contain at least first and last name.";
        }
    }

    if ($submittedData["genre"] === "") {
        $errors["genre"] = "Genre is required.";
    } elseif (!in_array($submittedData["genre"], $genres, true)) {
        $errors["genre"] = "Please choose a valid genre.";
    }

    if ($submittedData["year"] === "") {
        $errors["year"] = "Year is required.";
    } elseif (!ctype_digit($submittedData["year"]) || !preg_match("/^\d{4}$/", $submittedData["year"])) {
        $errors["year"] = "Year must be a 4-digit integer.";
    } elseif ((int) $submittedData["year"] < 1000 || (int) $submittedData["year"] > $currentYear) {
        $errors["year"] = "Year must be between 1000 and " . $currentYear . ".";
    }

    if ($submittedData["pages"] === "") {
        $errors["pages"] = "Pages is required.";
    } elseif (!ctype_digit($submittedData["pages"]) || (int) $submittedData["pages"] <= 0) {
        $errors["pages"] = "Pages must be a positive integer greater than 0.";
    }

    if ($submittedData["image_url"] !== "") {
        $decodedImageUrl = htmlspecialchars_decode($submittedData["image_url"], ENT_QUOTES);
        if (!filter_var($decodedImageUrl, FILTER_VALIDATE_URL)) {
            $errors["image_url"] = "Cover image must be a valid URL.";
        } elseif (!preg_match("/\.(jpg|jpeg|png|gif)$/i", $decodedImageUrl)) {
            $errors["image_url"] = "Cover image URL must end with .jpg, .jpeg, .png, or .gif.";
        }
    }

    if ($isEditMode && ($editingBookId === null || find_book_index($books, $editingBookId) === null)) {
        $errors["title"] = "The selected book could not be updated.";
    }

    if (empty($errors)) {
        if ($isEditMode) {
            $bookIndex = find_book_index($books, $editingBookId);

            if ($bookIndex !== null) {
                $books[$bookIndex] = [
                    "id" => $editingBookId,
                    "title" => $submittedData["title"],
                    "author" => $submittedData["author"],
                    "genre" => $submittedData["genre"],
                    "year" => (int) $submittedData["year"],
                    "pages" => (int) $submittedData["pages"],
                    "image_url" => $submittedData["image_url"],
                ];
                $_SESSION["success"] = "Book updated successfully.";
            }
        } else {
            $books[] = [
                "id" => next_book_id($books),
                "title" => $submittedData["title"],
                "author" => $submittedData["author"],
                "genre" => $submittedData["genre"],
                "year" => (int) $submittedData["year"],
                "pages" => (int) $submittedData["pages"],
                "image_url" => $submittedData["image_url"],
            ];
            $_SESSION["success"] = "Book added successfully.";
        }

        $_SESSION["books"] = $books;
        $submittedData = [
            "id" => "",
            "title" => "",
            "author" => "",
            "genre" => "",
            "year" => "",
            "pages" => "",
            "image_url" => "",
        ];

        header("Location: index.php");
        exit;
    }
}

// Edit mode from the query string.
if ($_SERVER["REQUEST_METHOD"] !== "POST" && isset($_GET["edit_id"])) {
    $requestedEditId = clean_input($_GET["edit_id"]);

    if (ctype_digit($requestedEditId)) {
        $bookIndex = find_book_index($books, (int) $requestedEditId);

        if ($bookIndex !== null) {
            $isEditMode = true;
            $editingBookId = (int) $requestedEditId;
            $submittedData = [
                "id" => $books[$bookIndex]["id"],
                "title" => $books[$bookIndex]["title"],
                "author" => $books[$bookIndex]["author"],
                "genre" => $books[$bookIndex]["genre"],
                "year" => $books[$bookIndex]["year"],
                "pages" => $books[$bookIndex]["pages"],
                "image_url" => $books[$bookIndex]["image_url"] ?? "",
            ];
        }
    }
}

// Search and sorting for table display.
$searchTerm = clean_input($_GET["search"] ?? "");
$sortColumn = clean_input($_GET["sort"] ?? "id");
$sortDirection = clean_input($_GET["dir"] ?? "asc");
$sortableColumns = ["id", "title", "author", "genre", "year", "pages"];

if (!in_array($sortColumn, $sortableColumns, true)) {
    $sortColumn = "id";
}

if (!in_array($sortDirection, ["asc", "desc"], true)) {
    $sortDirection = "asc";
}

$displayBooks = [];
foreach ($books as $book) {
    if (
        $searchTerm === "" ||
        stripos($book["title"], $searchTerm) !== false ||
        stripos($book["author"], $searchTerm) !== false
    ) {
        $displayBooks[] = $book;
    }
}

usort($displayBooks, function ($firstBook, $secondBook) use ($sortColumn, $sortDirection) {
    $firstValue = $firstBook[$sortColumn];
    $secondValue = $secondBook[$sortColumn];

    if (is_numeric($firstValue) && is_numeric($secondValue)) {
        $comparison = (int) $firstValue <=> (int) $secondValue;
    } else {
        $comparison = strcasecmp((string) $firstValue, (string) $secondValue);
    }

    return $sortDirection === "asc" ? $comparison : -$comparison;
});

$formAction = "index.php";
if ($isEditMode && $editingBookId !== null) {
    $formAction .= "?edit_id=" . urlencode((string) $editingBookId);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Book Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="h3 mb-1">Personal Book Library</h1>
                <p class="text-muted mb-0">Browse, add, update, and organize your books.</p>
            </div>
        </div>

        <?php if ($successMessage !== ""): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo e($successMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="bg-white border rounded p-4">
                    <h2 class="h5 mb-3"><?php echo $isEditMode ? "Edit Book" : "Add New Book"; ?></h2>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            Please fix the highlighted fields before submitting the form.
                        </div>
                    <?php endif; ?>

                    <form action="<?php echo e($formAction); ?>" method="post" novalidate>
                        <input type="hidden" name="action" value="<?php echo $isEditMode ? "update" : "save"; ?>">
                        <input type="hidden" name="id" value="<?php echo e($submittedData["id"]); ?>">

                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input
                                type="text"
                                class="form-control <?php echo isset($errors["title"]) ? "is-invalid" : ""; ?>"
                                id="title"
                                name="title"
                                value="<?php echo e($submittedData["title"]); ?>"
                            >
                            <?php if (isset($errors["title"])): ?>
                                <div class="invalid-feedback"><?php echo e($errors["title"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="author" class="form-label">Author</label>
                            <input
                                type="text"
                                class="form-control <?php echo isset($errors["author"]) ? "is-invalid" : ""; ?>"
                                id="author"
                                name="author"
                                value="<?php echo e($submittedData["author"]); ?>"
                            >
                            <?php if (isset($errors["author"])): ?>
                                <div class="invalid-feedback"><?php echo e($errors["author"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="genre" class="form-label">Genre</label>
                            <select
                                class="form-control form-select <?php echo isset($errors["genre"]) ? "is-invalid" : ""; ?>"
                                id="genre"
                                name="genre"
                            >
                                <option value="">Choose a genre</option>
                                <?php foreach ($genres as $genre): ?>
                                    <option value="<?php echo e($genre); ?>" <?php echo $submittedData["genre"] === $genre ? "selected" : ""; ?>>
                                        <?php echo e($genre); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors["genre"])): ?>
                                <div class="invalid-feedback"><?php echo e($errors["genre"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="year" class="form-label">Year</label>
                            <input
                                type="number"
                                class="form-control <?php echo isset($errors["year"]) ? "is-invalid" : ""; ?>"
                                id="year"
                                name="year"
                                min="1000"
                                max="<?php echo e($currentYear); ?>"
                                value="<?php echo e($submittedData["year"]); ?>"
                            >
                            <?php if (isset($errors["year"])): ?>
                                <div class="invalid-feedback"><?php echo e($errors["year"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="pages" class="form-label">Pages</label>
                            <input
                                type="number"
                                class="form-control <?php echo isset($errors["pages"]) ? "is-invalid" : ""; ?>"
                                id="pages"
                                name="pages"
                                min="1"
                                value="<?php echo e($submittedData["pages"]); ?>"
                            >
                            <?php if (isset($errors["pages"])): ?>
                                <div class="invalid-feedback"><?php echo e($errors["pages"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="image_url" class="form-label">Cover Image URL</label>
                            <input
                                type="url"
                                class="form-control <?php echo isset($errors["image_url"]) ? "is-invalid" : ""; ?>"
                                id="image_url"
                                name="image_url"
                                value="<?php echo e($submittedData["image_url"]); ?>"
                            >
                            <?php if (isset($errors["image_url"])): ?>
                                <div class="invalid-feedback"><?php echo e($errors["image_url"]); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $isEditMode ? "Update Book" : "Add Book"; ?>
                            </button>
                            <?php if ($isEditMode): ?>
                                <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="bg-white border rounded p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                        <h2 class="h5 mb-0">Book List</h2>
                        <form class="d-flex gap-2" action="index.php" method="get">
                            <input
                                type="search"
                                class="form-control"
                                name="search"
                                placeholder="Search title or author"
                                value="<?php echo e($searchTerm); ?>"
                            >
                            <button type="submit" class="btn btn-outline-primary">Search</button>
                            <?php if ($searchTerm !== ""): ?>
                                <a class="btn btn-outline-secondary" href="index.php">Clear</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col"><?php echo make_sort_link("id", "#", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                    <th scope="col">Cover</th>
                                    <th scope="col"><?php echo make_sort_link("title", "Title", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                    <th scope="col"><?php echo make_sort_link("author", "Author", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                    <th scope="col"><?php echo make_sort_link("genre", "Genre", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                    <th scope="col"><?php echo make_sort_link("year", "Year", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                    <th scope="col"><?php echo make_sort_link("pages", "Pages", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($displayBooks)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No books found.</td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($displayBooks as $book): ?>
                                    <tr>
                                        <td><?php echo e($book["id"]); ?></td>
                                        <td>
                                            <?php if (!empty($book["image_url"])): ?>
                                                <img
                                                    src="<?php echo e($book["image_url"]); ?>"
                                                    alt="<?php echo e($book["title"]); ?> cover"
                                                    class="img-thumbnail"
                                                    style="width: 54px; height: 70px; object-fit: cover;"
                                                >
                                            <?php else: ?>
                                                <span class="text-muted">No cover</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo e($book["title"]); ?></td>
                                        <td><?php echo e($book["author"]); ?></td>
                                        <td><?php echo e($book["genre"]); ?></td>
                                        <td><?php echo e((int) $book["year"]); ?></td>
                                        <td><?php echo e((int) $book["pages"]); ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a class="btn btn-sm btn-outline-primary" href="index.php?edit_id=<?php echo e($book["id"]); ?>">Edit</a>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteBookModal<?php echo e($book["id"]); ?>"
                                                >
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php foreach ($displayBooks as $book): ?>
                        <?php $modalId = "deleteBookModal" . (int) $book["id"]; ?>
                        <div class="modal fade" id="<?php echo e($modalId); ?>" tabindex="-1" aria-labelledby="<?php echo e($modalId); ?>Label" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h3 class="modal-title fs-5" id="<?php echo e($modalId); ?>Label">Are you sure?</h3>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        Delete "<?php echo e($book["title"]); ?>" from your library?
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form action="index.php" method="post">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="delete_id" value="<?php echo e($book["id"]); ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
