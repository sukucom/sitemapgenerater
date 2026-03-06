<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pro Sitemap Generator</title>
    <meta name="description" content="Professional queue-based XML sitemap generator for any website.">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm glass-nav">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fa-solid fa-sitemap me-2"></i> ProSitemap<span class="fw-light">Gen</span>
            </a>
            <div class="d-flex status-badges">
                <span
                    class="badge bg-success-subtle border border-success border-opacity-25 text-success rounded-pill px-3 py-2"><i
                        class="fa-solid fa-bolt me-1"></i> Core Engine Ready</span>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <!-- Header -->
        <div class="row mb-5 text-center">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-5 fw-bold text-dark mb-3">Generate Professional XML Sitemaps</h1>
                <p class="lead text-muted">Crawl any website, extract internal links, and generate an SEO-optimized
                    sitemap.xml completely queue-based with no timeouts.</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Configuration Panel -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100 configuration-card">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                        <h5 class="fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i>Crawl Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="crawlerForm">
                            <div class="mb-4">
                                <label for="startUrl" class="form-label fw-medium">Website URL <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i
                                            class="fa-solid fa-globe text-muted"></i></span>
                                    <input type="url" class="form-control border-start-0 ps-0 form-control-lg"
                                        id="startUrl" placeholder="https://example.com" required>
                                </div>
                                <div class="form-text mt-2"><i class="fa-solid fa-circle-info me-1"></i> Must include
                                    http:// or https://</div>
                            </div>

                            <div class="mb-4">
                                <label for="maxPages" class="form-label fw-medium d-flex justify-content-between">
                                    <span>Maximum Pages</span>
                                    <span class="badge bg-light text-dark border" id="maxPagesVal">500</span>
                                </label>
                                <input type="range" class="form-range custom-range" id="maxPages" min="10" max="10000"
                                    step="10" value="500">
                                <div class="d-flex justify-content-between form-text">
                                    <span>10</span>
                                    <span>10,000+</span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="maxDepth" class="form-label fw-medium d-flex justify-content-between">
                                    <span>Crawl Depth Limits</span>
                                    <span class="badge bg-light text-dark border" id="maxDepthVal">5</span>
                                </label>
                                <input type="range" class="form-range custom-range" id="maxDepth" min="1" max="15"
                                    step="1" value="5">
                                <div class="d-flex justify-content-between form-text">
                                    <span>Level 1</span>
                                    <span>Level 15+</span>
                                </div>
                            </div>

                            <div class="d-grid gap-2 mt-4 pt-2">
                                <button type="submit" class="btn btn-primary btn-lg shadow-sm" id="btnStart">
                                    <i class="fa-solid fa-rocket me-2"></i> Start Crawling
                                </button>
                                <button type="button" class="btn btn-outline-danger shadow-sm d-none" id="btnStop">
                                    <i class="fa-solid fa-circle-stop me-2"></i> Stop Process
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Status Panel -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100 status-card">
                    <div
                        class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold m-0"><i class="fa-solid fa-chart-line text-primary me-2"></i>Live Progress
                        </h5>
                        <div class="spinner-grow text-primary spinner-grow-sm d-none" id="liveIndicator" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-center">

                        <!-- Initial State -->
                        <div id="statusEmpty" class="text-center py-5 text-muted">
                            <div class="mb-3">
                                <i class="fa-solid fa-robot fa-4x text-light-gray opacity-50"></i>
                            </div>
                            <h5 class="fw-medium">Ready to crawl</h5>
                            <p class="mb-0">Enter a website URL and configure parameters to begin extraction.</p>
                        </div>

                        <!-- Active State -->
                        <div id="statusActive" class="d-none">
                            <div class="row text-center mb-4 g-3">
                                <div class="col-sm-4">
                                    <div class="p-3 rounded bg-light border">
                                        <div class="text-muted small text-uppercase fw-semibold mb-1">Queue Size</div>
                                        <h3 class="mb-0 fw-bold text-primary" id="statQueue">0</h3>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="p-3 rounded bg-light border">
                                        <div class="text-muted small text-uppercase fw-semibold mb-1">Crawled Pages
                                        </div>
                                        <h3 class="mb-0 fw-bold text-success" id="statCrawled">0</h3>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="p-3 rounded bg-light border">
                                        <div class="text-muted small text-uppercase fw-semibold mb-1">Discovered Links
                                        </div>
                                        <h3 class="mb-0 fw-bold text-dark" id="statDiscovered">0</h3>
                                    </div>
                                </div>
                            </div>

                            <div class="progress-wrapper mb-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="small fw-semibold text-muted">Overall Progress (Est.)</span>
                                    <span class="small fw-bold text-primary" id="progressPercentage">0%</span>
                                </div>
                                <div class="progress" style="height: 12px; border-radius: 10px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                        id="progressBar" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>

                            <div
                                class="alert alert-secondary border-0 small text-truncate d-flex align-items-center mb-0 mt-4 rounded-3">
                                <i class="fa-solid fa-spinner fa-spin me-2 text-primary" id="crawlingIcon"></i>
                                <span class="fw-semibold me-2">Processing:</span>
                                <span id="currentUrlText" class="text-muted">Waiting...</span>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="row mt-4 d-none" id="actionBar">
            <div class="col-12 text-end">
                <button class="btn btn-outline-secondary me-2 px-4" id="btnExportCsv">
                    <i class="fa-solid fa-file-csv me-2"></i> Export CSV
                </button>
                <button class="btn btn-success px-4" id="btnGenerateSitemap">
                    <i class="fa-solid fa-code me-2"></i> Generate XML Sitemap
                </button>
            </div>
        </div>

        <!-- Results Table -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm outline-card">
                    <div
                        class="card-header bg-white border-bottom pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold m-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Discovered URLs
                        </h5>
                        <span class="badge bg-primary rounded-pill px-3 py-2" id="tableCountBadge">0 URLs</span>
                    </div>
                    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                        <table class="table table-hover table-borderless align-middle mb-0" id="resultsTable">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="ps-4">URL</th>
                                    <th>Depth</th>
                                    <th>Priority</th>
                                    <th>ChangeFreq</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Empty State row -->
                                <tr id="tableEmptyState">
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        No URLs discovered yet. Start crawling to see results.
                                    </td>
                                </tr>
                                <!-- Results will be appended here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <footer class="text-center mt-5 py-4 text-muted small border-top">
            <p class="mb-0">ProSitemapGen &copy; 2026. Designed for speed, avoiding PHP limits via asynchronous
                batching.</p>
        </footer>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
</body>

</html>