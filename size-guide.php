<?php
session_name('ecommerce_session');
session_start();
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/url_helpers.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Size Guide - Custom Clothing Platform</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg: #ffffff;
            --card: #ffffff;
            --muted: #6b7280;
            --accent-1: #ea580c;
            --accent-1-dark: #dc2626;
            --accent-2: #f97316;
            --accent-2-light: #fb923c;
            --success: #10b981;
            --success-dark: #0e9f6e;
            --success-light: #34d399;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --radius: 12px;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            --bg-light: #f9fafb;
        }

        body {
            background: var(--bg);
            font-family: 'Open Sans', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: var(--text-dark);
            margin: 0;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
        }

        .hero-section {
            background: linear-gradient(135deg, var(--accent-1) 0%, var(--accent-2) 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
        }

        .hero-section h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .content-section {
            padding: 4rem 0;
        }

        .info-card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
        }

        .size-tabs {
            border-bottom: 2px solid var(--border-light);
            margin-bottom: 2rem;
        }

        .size-tab {
            background: none;
            border: none;
            padding: 1rem 1.5rem;
            color: var(--text-muted);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        .size-tab.active {
            color: var(--accent-1);
            border-bottom-color: var(--accent-1);
        }

        .size-tab:hover {
            color: var(--accent-1);
        }

        .size-table {
            background: var(--card);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
        }

        .size-table table {
            margin: 0;
        }

        .size-table th {
            background: var(--bg-light);
            color: var(--text-dark);
            font-weight: 600;
            border: none;
            padding: 1rem;
            text-align: center;
        }

        .size-table td {
            padding: 1rem;
            border-color: var(--border-light);
            text-align: center;
        }

        .size-table tbody tr:hover {
            background: var(--bg-light);
        }

        .size-table .size-label {
            font-weight: 600;
            color: var(--accent-1);
        }

        .measurement-guide {
            background: var(--bg-light);
            border-radius: 12px;
            padding: 2rem;
            margin: 2rem 0;
        }

        .measurement-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .measurement-item:last-child {
            margin-bottom: 0;
        }

        .measurement-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .measurement-content h5 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .measurement-content p {
            color: var(--text-muted);
            margin: 0;
            line-height: 1.6;
        }

        .fit-guide {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }

        .fit-card {
            background: var(--card);
            border-radius: 12px;
            padding: 1.5rem;
            border: 2px solid var(--border-light);
            text-align: center;
            transition: all 0.3s ease;
        }

        .fit-card:hover {
            border-color: var(--accent-1);
            box-shadow: 0 4px 20px rgba(234, 88, 12, 0.1);
        }

        .fit-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }

        .fit-card h4 {
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .fit-card p {
            color: var(--text-muted);
            margin: 0;
            line-height: 1.6;
        }

        .size-calculator {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-light);
        }

        .form-control {
            border: 1px solid var(--border-light);
            border-radius: 8px;
            padding: 0.75rem 1rem;
        }

        .form-control:focus {
            border-color: var(--accent-1);
            box-shadow: 0 0 0 0.2rem rgba(234, 88, 12, 0.25);
        }

        .btn-primary {
            background: var(--accent-1);
            border-color: var(--accent-1);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: var(--accent-1-dark);
            border-color: var(--accent-1-dark);
        }

        .btn-outline-primary {
            color: var(--accent-1);
            border-color: var(--accent-1);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }

        .btn-outline-primary:hover {
            background: var(--accent-1);
            border-color: var(--accent-1);
        }

        .result-box {
            background: linear-gradient(135deg, var(--success) 0%, var(--success-light) 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            margin-top: 1rem;
            display: none;
        }

        .result-box.show {
            display: block;
        }

        .result-box h4 {
            margin-bottom: 0.5rem;
        }

        .result-box p {
            margin: 0;
            opacity: 0.9;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .hero-section {
                padding: 3rem 0;
            }
            
            .content-section {
                padding: 3rem 0;
            }
            
            .size-tabs {
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .measurement-item {
                flex-direction: column;
                text-align: center;
            }
            
            .measurement-icon {
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1><i class="fas fa-ruler me-3"></i>Size Guide</h1>
            <p>Find your perfect fit with our comprehensive sizing charts and measurement guide.</p>
        </div>
    </section>

    <!-- Size Guide Content -->
    <section class="content-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Size Tabs -->
                    <div class="info-card">
                        <div class="size-tabs">
                            <button class="size-tab active" onclick="showTab('tshirts')">T-Shirts</button>
                            <button class="size-tab" onclick="showTab('hoodies')">Hoodies</button>
                            <button class="size-tab" onclick="showTab('tanks')">Tank Tops</button>
                            <button class="size-tab" onclick="showTab('polo')">Polo Shirts</button>
                        </div>

                        <!-- T-Shirts Size Chart -->
                        <div id="tshirts" class="tab-content active">
                            <h3 class="mb-3">T-Shirts Size Chart</h3>
                            <div class="size-table">
                            <table class="table table-hover mb-0">
                                <thead>
                                <tr>
                                    <th>Size</th>
                                    <th>Chest (cm)</th>
                                    <th>Length (cm)</th>
                                    <th>Shoulder (cm)</th>
                                    <th>Sleeve (cm)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr><td>XS</td><td>86</td><td>66</td><td>41</td><td>19</td></tr>
                                <tr><td>S</td><td>92</td><td>68</td><td>43</td><td>20</td></tr>
                                <tr><td>M</td><td>98</td><td>70</td><td>45</td><td>21</td></tr>
                                <tr><td>L</td><td>104</td><td>72</td><td>47</td><td>22</td></tr>
                                <tr><td>XL</td><td>110</td><td>74</td><td>49</td><td>23</td></tr>
                                <tr><td>XXL</td><td>116</td><td>76</td><td>51</td><td>24</td></tr>
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <!-- Hoodies Size Chart -->
                        <div id="hoodies" class="tab-content">
                            <h3 class="mb-3">Hoodies Size Chart</h3>
                            <div class="size-table">
                            <table class="table table-hover mb-0">
                                <thead>
                                <tr>
                                    <th>Size</th>
                                    <th>Chest (cm)</th>
                                    <th>Length (cm)</th>
                                    <th>Shoulder (cm)</th>
                                    <th>Sleeve (cm)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr><td>XS</td><td>90</td><td>67</td><td>42</td><td>60</td></tr>
                                <tr><td>S</td><td>96</td><td>69</td><td>44</td><td>62</td></tr>
                                <tr><td>M</td><td>102</td><td>71</td><td>46</td><td>64</td></tr>
                                <tr><td>L</td><td>108</td><td>73</td><td>48</td><td>66</td></tr>
                                <tr><td>XL</td><td>114</td><td>75</td><td>50</td><td>68</td></tr>
                                <tr><td>XXL</td><td>120</td><td>77</td><td>52</td><td>70</td></tr>
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <!-- Tank Tops Size Chart -->
                        <div id="tanks" class="tab-content">
                            <h3 class="mb-3">Tank Tops Size Chart</h3>
                            <div class="size-table">
                            <table class="table table-hover mb-0">
                                <thead>
                                <tr>
                                    <th>Size</th>
                                    <th>Chest (cm)</th>
                                    <th>Length (cm)</th>
                                    <th>Shoulder (cm)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr><td>XS</td><td>84</td><td>64</td><td>38</td></tr>
                                <tr><td>S</td><td>90</td><td>66</td><td>40</td></tr>
                                <tr><td>M</td><td>96</td><td>68</td><td>42</td></tr>
                                <tr><td>L</td><td>102</td><td>70</td><td>44</td></tr>
                                <tr><td>XL</td><td>108</td><td>72</td><td>46</td></tr>
                                <tr><td>XXL</td><td>114</td><td>74</td><td>48</td></tr>
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <!-- Polo Shirts Size Chart -->
                        <div id="polo" class="tab-content">
                            <h3 class="mb-3">Polo Shirts Size Chart</h3>
                            <div class="size-table">
                            <table class="table table-hover mb-0">
                                <thead>
                                <tr>
                                    <th>Size</th>
                                    <th>Chest (cm)</th>
                                    <th>Length (cm)</th>
                                    <th>Shoulder (cm)</th>
                                    <th>Sleeve (cm)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr><td>XS</td><td>88</td><td>67</td><td>42</td><td>20</td></tr>
                                <tr><td>S</td><td>94</td><td>69</td><td>44</td><td>21</td></tr>
                                <tr><td>M</td><td>100</td><td>71</td><td>46</td><td>22</td></tr>
                                <tr><td>L</td><td>106</td><td>73</td><td>48</td><td>23</td></tr>
                                <tr><td>XL</td><td>112</td><td>75</td><td>50</td><td>24</td></tr>
                                <tr><td>XXL</td><td>118</td><td>77</td><td>52</td><td>25</td></tr>
                                </tbody>
                            </table>
                            </div>
                        </div>
                        </div>


                    <!-- How to Measure -->
                    <div class="info-card">
                        <h2 class="mb-4">How to Measure</h2>
                        <p class="mb-4">For the most accurate fit, measure yourself or a similar garment you already own.</p>
                        
                        <div class="measurement-guide">
                            <div class="measurement-item">
                                <div class="measurement-icon">
                                    <i class="fas fa-arrows-alt-h"></i>
                                </div>
                                <div class="measurement-content">
                                    <h5>Chest/Bust</h5>
                                    <p>Measure around the fullest part of your chest, keeping the tape measure level and snug but not tight.</p>
                                </div>
                            </div>

                            <div class="measurement-item">
                                <div class="measurement-icon">
                                    <i class="fas fa-arrows-alt-v"></i>
                                </div>
                                <div class="measurement-content">
                                    <h5>Length</h5>
                                    <p>Measure from the highest point of the shoulder down to the desired length.</p>
                                </div>
                            </div>

                            <div class="measurement-item">
                                <div class="measurement-icon">
                                    <i class="fas fa-ruler-horizontal"></i>
                                </div>
                                <div class="measurement-content">
                                    <h5>Shoulder Width</h5>
                                    <p>Measure from shoulder point to shoulder point across the back.</p>
                                </div>
                            </div>

                            <div class="measurement-item">
                                <div class="measurement-icon">
                                    <i class="fas fa-ruler"></i>
                                </div>
                                <div class="measurement-content">
                                    <h5>Sleeve Length</h5>
                                    <p>Measure from the shoulder seam down to the end of the sleeve.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Fit Guide -->
                    <div class="info-card">
                        <h2 class="mb-4">Fit Guide</h2>
                        <div class="fit-guide">
                            <div class="fit-card">
                                <div class="fit-icon">
                                    <i class="fas fa-compress-alt"></i>
                                </div>
                                <h4>Slim Fit</h4>
                                <p>Close to the body with minimal ease. Choose your exact size or size down for a tighter fit.</p>
                            </div>

                            <div class="fit-card">
                                <div class="fit-icon">
                                    <i class="fas fa-expand-alt"></i>
                                </div>
                                <h4>Regular Fit</h4>
                                <p>Comfortable fit with room to move. True to size for most people.</p>
                            </div>

                            <div class="fit-card">
                                <div class="fit-icon">
                                    <i class="fas fa-arrows-alt"></i>
                                </div>
                                <div class="fit-content">
                                    <h4>Relaxed Fit</h4>
                                    <p>Loose and comfortable with extra room. Consider sizing down if you prefer a closer fit.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Size Calculator -->
                    <div class="size-calculator">
                        <h3 class="mb-4">Size Calculator</h3>
                        <p class="text-muted mb-3">Enter your measurements to find your recommended size:</p>
                        
                        <form id="sizeCalculator">
                            <div class="mb-3">
                                <label for="chestMeasurement" class="form-label">Chest Measurement (cm)</label>
                                <input type="number" class="form-control" id="chestMeasurement" placeholder="e.g. 96">
                            </div>

                            <div class="mb-3">
                                <label for="heightMeasurement" class="form-label">Height (cm)</label>
                                <input type="number" class="form-control" id="heightMeasurement" placeholder="e.g. 175">
                            </div>

                            <div class="mb-3">
                                <label for="fitPreference" class="form-label">Preferred Fit</label>
                                <select class="form-control" id="fitPreference">
                                    <option value="slim">Slim Fit</option>
                                    <option value="regular" selected>Regular Fit</option>
                                    <option value="relaxed">Relaxed Fit</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-calculator me-2"></i>Calculate Size
                            </button>
                        </form>

                        <div id="sizeResult" class="result-box">
                            <h4>Recommended Size: <span id="recommendedSize"></span></h4>
                            <p>Based on your measurements and fit preference</p>
                        </div>
                    </div>

                    <div class="info-card mt-4">
                        <h4 class="mb-3">Size Exchange</h4>
                        <p class="text-muted mb-3">Wrong size? We offer free size exchanges within 14 days.</p>
                        <a href="returns.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-exchange-alt me-2"></i>Exchange Policy
                        </a>
                    </div>

                    <div class="info-card">
                        <h4 class="mb-3">Need Help?</h4>
                        <p class="text-muted mb-3">Still unsure about sizing?</p>
                        <div class="d-grid gap-2">
                            <a href="contact.php" class="btn btn-outline-primary">
                                <i class="fas fa-envelope me-2"></i>Contact Support
                            </a>
                            <a href="help.php" class="btn btn-outline-primary">
                                <i class="fas fa-question-circle me-2"></i>Help Center
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.size-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }

        document.getElementById('sizeCalculator').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const chest = parseInt(document.getElementById('chestMeasurement').value);
            const height = parseInt(document.getElementById('heightMeasurement').value);
            const fit = document.getElementById('fitPreference').value;
            
            if (!chest || !height) {
                alert('Please enter both chest measurement and height.');
                return;
            }
            
            let recommendedSize = '';
            
            // Size calculation logic based on chest measurement
            if (chest <= 91) {
                recommendedSize = 'XS';
            } else if (chest <= 96) {
                recommendedSize = 'S';
            } else if (chest <= 101) {
                recommendedSize = 'M';
            } else if (chest <= 106) {
                recommendedSize = 'L';
            } else if (chest <= 111) {
                recommendedSize = 'XL';
            } else {
                recommendedSize = 'XXL';
            }
            
            // Adjust for fit preference
            if (fit === 'slim' && recommendedSize !== 'XS') {
                // Size down for slim fit
                const sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                const currentIndex = sizes.indexOf(recommendedSize);
                if (currentIndex > 0) {
                    recommendedSize = sizes[currentIndex - 1];
                }
            } else if (fit === 'relaxed' && recommendedSize !== 'XXL') {
                // Size up for relaxed fit
                const sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                const currentIndex = sizes.indexOf(recommendedSize);
                if (currentIndex < sizes.length - 1) {
                    recommendedSize = sizes[currentIndex + 1];
                }
            }
            
            // Show result
            document.getElementById('recommendedSize').textContent = recommendedSize;
            document.getElementById('sizeResult').classList.add('show');
        });
    </script>
</body>
</html>
