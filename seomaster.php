<?php
 

if (!defined('IN_GS')) { die('Access denied'); }

# Plugin constants
define('SEOMASTER_ID', 'seomaster');
define('SEOMASTER_FILE', GSDATAOTHERPATH . 'seomaster_config.json');

# Register plugin
register_plugin(
    SEOMASTER_ID,
    'SEO Master',
    '1.0',
    'multicolor',
    'https://getsimple-ce.ovh/donate',
    'Complete SEO analysis with live editor scoring',
    'plugins',
    'seomaster_main_page'
);

# Add menu item - tylko jeden!
add_action('plugins-sidebar', 'createSideMenu', array(
    SEOMASTER_ID,
    'SEO Master 🔋',
    'load.php?id=' . SEOMASTER_ID,
    'plugins'
));

# Hooks
add_action('header', 'seomaster_admin_header');
add_action('theme-header', 'seomaster_frontend_topbar');
add_action('edit-extras', 'seomaster_edit_panel');

# Handle AJAX analysis requests
if (isset($_GET['seomaster_ajax']) && cookie_check()) {
    seomaster_ajax_analyze();
    exit;
}

# ============================================
# MAIN PAGE WITH TABS
# ============================================

function seomaster_main_page() {
    global $SITEURL, $SITENAME;
    
    # Handle settings save
    if (isset($_POST['save_seomaster_settings'])) {
        $settings = array(
            'position' => isset($_POST['position']) ? $_POST['position'] : 'top',
            'enabled' => isset($_POST['enabled']) ? true : false,
            'show_details_default' => isset($_POST['show_details_default']) ? true : false
        );
        
        if (seomaster_save_settings($settings)) {
            echo '<div class="updated" style="padding: 15px; margin: 20px 0; background: #d1fae5; border: 1px solid #10b981; color: #065f46; border-radius: 6px;"><strong>✓ Success!</strong> Settings saved successfully!</div>';
        } else {
            echo '<div class="error" style="padding: 15px; margin: 20px 0; background: #fee2e2; border: 1px solid #ef4444; color: #991b1b; border-radius: 6px;"><strong>✖ Error!</strong> Could not save settings.</div>';
        }
    }
    
    $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'analysis';
    
    ?>
    <style>
        .seo-master-wrapper {
            padding: 30px;
            max-width: 1400px;
            background: #f9fafb;
            margin: 20px;
            border-radius: 8px;
        }
        .seo-master-wrapper h2 {
            font-size: 28px;
            color: #1f2937;
            margin: 0 0 25px 0;
            padding-bottom: 15px;
            border-bottom: 3px solid #6366f1;
        }
        .seo-tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 25px;
            border-bottom: 2px solid #e5e7eb;
        }
        .seo-tab {
            padding: 12px 24px;
            background: white;
            border: 1px solid #e5e7eb;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            color: #6b7280;
            text-decoration: none;
            transition: all 0.2s;
            position: relative;
            top: 2px;
        }
        .seo-tab:hover {
            background: #f9fafb;
            color: #6366f1;
        }
        .seo-tab.active {
            background: white;
            color: #6366f1;
            border-color: #6366f1;
            border-bottom: 2px solid white;
        }
        .seo-tab-content {
            display: none;
        }
        .seo-tab-content.active {
            display: block;
        }
        
        /* Analysis styles */
        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #1e40af;
        }
        .seo-score {
            font-size: 48px;
            font-weight: bold;
            margin: 20px 0;
        }
        .seo-score.good { color: #10b981; }
        .seo-score.warning { color: #f59e0b; }
        .seo-score.bad { color: #ef4444; }
        .seo-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .seo-section h3 {
            margin-top: 0;
            border-bottom: 2px solid #6366f1;
            padding-bottom: 10px;
            color: #1f2937;
        }
        .seo-item {
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: flex-start;
        }
        .seo-item:last-child {
            border-bottom: none;
        }
        .seo-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 10px;
            flex-shrink: 0;
        }
        .status-ok { background: #d1fae5; color: #065f46; }
        .status-warning { background: #fef3c7; color: #92400e; }
        .status-error { background: #fee2e2; color: #991b1b; }
        .page-selector {
            margin: 20px 0;
            padding: 20px;
            background: white;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .page-selector select {
            padding: 10px;
            font-size: 14px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            min-width: 300px;
        }
        .page-selector button {
            padding: 10px 20px;
            margin-left: 10px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }
        .page-selector button:hover {
            background: #4f46e5;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        }
        .analyze-all-btn {
            background: #10b981 !important;
        }
        .analyze-all-btn:hover {
            background: #059669 !important;
        }
        .pages-summary {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .page-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            transition: all 0.2s;
        }
        .page-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }
        .page-card h4 {
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #1f2937;
        }
        .page-card .score {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
        }
        .stat-item {
            text-align: center;
        }
        .stat-item strong {
            display: block;
            font-size: 24px;
            color: #6366f1;
        }
        .stat-item span {
            font-size: 12px;
            color: #6b7280;
        }
        .progress-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-fill {
            height: 100%;
            transition: width 0.3s;
        }
        .progress-fill.good { background: #10b981; }
        .progress-fill.warning { background: #f59e0b; }
        .progress-fill.bad { background: #ef4444; }
        .recommendations {
            background: #eff6ff;
            padding: 15px;
            border-left: 4px solid #6366f1;
            margin: 15px 0;
            border-radius: 4px;
        }
        .recommendations h4 {
            margin-top: 0;
            color: #1e40af;
        }
        .recommendations ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        .recommendations li {
            margin: 5px 0;
            color: #1e40af;
        }
        
        /* Settings styles */
        .settings-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
        }
        .settings-section h3 {
            font-size: 18px;
            color: #374151;
            margin: 0 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 1px solid #e5e7eb;
        }
        .setting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .setting-row:last-child {
            border-bottom: none;
        }
        .setting-label {
            flex: 1;
            padding-right: 30px;
        }
        .setting-label label {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 5px;
        }
        .setting-label .description {
            font-size: 13px;
            color: #6b7280;
            margin: 5px 0 0 0;
        }
        .setting-control {
            flex-shrink: 0;
        }
        .setting-select {
            padding: 10px 15px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            min-width: 280px;
            background: white;
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 56px;
            height: 28px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #d1d5db;
            transition: 0.3s;
            border-radius: 28px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 4px;
            bottom: 4px;
            background: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background: #6366f1;
        }
        input:checked + .slider:before {
            transform: translateX(28px);
        }
        .settings-actions {
            padding: 25px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            text-align: right;
        }
        .btn-primary {
            padding: 12px 32px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-primary:hover {
            background: #4f46e5;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        }
        .btn-primary:active {
            transform: translateY(0);
        }
    </style>
    
    <div class="seo-master-wrapper">
        <h2>🔋 SEO Master - <?php echo htmlspecialchars($SITENAME); ?></h2>
        
        <div class="seo-tabs">
            <a href="load.php?id=<?php echo SEOMASTER_ID; ?>&tab=analysis" 
               class="seo-tab <?php echo $active_tab === 'analysis' ? 'active' : ''; ?>">
                📊 Analysis
            </a>
            <a href="load.php?id=<?php echo SEOMASTER_ID; ?>&tab=settings" 
               class="seo-tab <?php echo $active_tab === 'settings' ? 'active' : ''; ?>">
                ⚙️ Settings
            </a>
        </div>
        
        <!-- ANALYSIS TAB -->
        <div class="seo-tab-content <?php echo $active_tab === 'analysis' ? 'active' : ''; ?>">
            <?php seomaster_analysis_content(); ?>
        </div>
        
        <!-- SETTINGS TAB -->
        <div class="seo-tab-content <?php echo $active_tab === 'settings' ? 'active' : ''; ?>">
            <?php seomaster_settings_content(); ?>
        </div>
    </div>

 
	<footer class="w3-padding-top-32 margin-bottom-none w3-border-top">
			<p style="background:#fafafa;padding:10px;border:solid 1px #ddd;border-radius:5px;margin:16px;">Made with 
				<span class="credit-icon">❤️</span> especially for "
				<b><?php global $USR; echo $USR;?></b>". Is this plugin useful to you?
	
				<span class="w3-btn w3-khaki w3-border w3-border-red w3-round-xlarge">
					<a href="https://getsimple-ce.ovh/donate" target="_blank" class="donateButton">
						<b>Buy Us A Coffee </b>
						<svg
							xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="24" height="24" viewBox="0 0 24 24">
							<path fill="currentColor" fill-opacity="0" d="M17 14v4c0 1.66 -1.34 3 -3 3h-6c-1.66 0 -3 -1.34 -3 -3v-4Z">
								<animate fill="freeze" attributeName="fill-opacity" begin="0.8s" dur="0.5s" values="0;1"/>
							</path>
							<g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
								<path stroke-dasharray="48" stroke-dashoffset="48" d="M17 9v9c0 1.66 -1.34 3 -3 3h-6c-1.66 0 -3 -1.34 -3 -3v-9Z">
									<animate fill="freeze" attributeName="stroke-dashoffset" dur="0.6s" values="48;0"/>
								</path>
								<path stroke-dasharray="14" stroke-dashoffset="14" d="M17 9h3c0.55 0 1 0.45 1 1v3c0 0.55 -0.45 1 -1 1h-3">
									<animate fill="freeze" attributeName="stroke-dashoffset" begin="0.6s" dur="0.2s" values="14;0"/>
								</path>
								<mask id="lineMdCoffeeHalfEmptyFilledLoop0">
									<path stroke="#fff" d="M8 0c0 2-2 2-2 4s2 2 2 4-2 2-2 4 2 2 2 4M12 0c0 2-2 2-2 4s2 2 2 4-2 2-2 4 2 2 2 4M16 0c0 2-2 2-2 4s2 2 2 4-2 2-2 4 2 2 2 4">
										<animateMotion calcMode="linear" dur="3s" path="M0 0v-8" repeatCount="indefinite"/>
									</path>
								</mask>
								<rect width="24" height="0" y="7" fill="currentColor" mask="url(#lineMdCoffeeHalfEmptyFilledLoop0)">
									<animate fill="freeze" attributeName="y" begin="0.8s" dur="0.6s" values="7;2"/>
									<animate fill="freeze" attributeName="height" begin="0.8s" dur="0.6s" values="0;5"/>
								</rect>
							</g>
						</svg>
					</a>
				</span>
			</p>
		</footer>
    <?php
}

# ============================================
# ANALYSIS TAB CONTENT
# ============================================

function seomaster_analysis_content() {
    global $SITEURL;
    
    echo '<div class="info-box">';
    echo '<strong>Full Page Analysis:</strong> Frontend analyzes complete rendered HTML (with template). Backend editor analyzes content, keywords (meta), and description (metad) from XML. Word count is from page content only.';
    echo '</div>';
    
    $pages = seomaster_get_pages_data();
    
    if (empty($pages)) {
        echo '<div class="seo-section"><p>No pages found.</p></div>';
        return;
    }
    
    echo '<div class="page-selector">';
    echo '<form method="post" action="load.php?id=' . SEOMASTER_ID . '&tab=analysis">';
    echo '<select name="page_to_analyze">';
    echo '<option value="">Select page</option>';
    
    foreach ($pages as $page) {
        $selected = (isset($_POST['page_to_analyze']) && $_POST['page_to_analyze'] == $page['slug']) ? 'selected' : '';
        echo '<option value="' . htmlspecialchars($page['slug']) . '" ' . $selected . '>' . htmlspecialchars($page['title']) . '</option>';
    }
    
    echo '</select>';
    echo '<button type="submit" name="analyze_single">Analyze</button>';
    echo '<button type="submit" name="analyze_all" class="analyze-all-btn">Analyze All</button>';
    echo '</form>';
    echo '</div>';
    
    if (isset($_POST['analyze_single']) && !empty($_POST['page_to_analyze'])) {
        $slug = $_POST['page_to_analyze'];
        $analysis = seomaster_analyze_full_page($slug, $SITEURL);
        
        if ($analysis) {
            $page_data = seomaster_get_page_data($slug);
            seomaster_display_page_analysis($page_data, $analysis);
        } else {
            echo '<div class="seo-section"><p style="color: #dc2626;">Error analyzing page.</p></div>';
        }
    }
    
    if (isset($_POST['analyze_all'])) {
        echo '<h3 style="margin-top: 30px; color: #1f2937;">All Pages Summary</h3>';
        
        $analyses = array();
        $total_score = 0;
        
        foreach ($pages as $page) {
            $analysis = seomaster_analyze_full_page($page['slug'], $SITEURL);
            if ($analysis) {
                $page_data = seomaster_get_page_data($page['slug']);
                $analyses[] = array('page' => $page_data, 'analysis' => $analysis);
                $total_score += $analysis['score'];
            }
        }
        
        if (!empty($analyses)) {
            $avg_score = round($total_score / count($analyses));
            $avg_class = seomaster_get_score_class($avg_score);
            
            echo '<div class="seo-section">';
            echo '<h3>Average Score</h3>';
            echo '<div class="seo-score ' . $avg_class . '">' . $avg_score . '%</div>';
            echo '<div class="progress-bar"><div class="progress-fill ' . $avg_class . '" style="width: ' . $avg_score . '%;"></div></div>';
            echo '</div>';
            
            echo '<div class="pages-summary">';
            foreach ($analyses as $item) {
                $score = $item['analysis']['score'];
                $scoreClass = seomaster_get_score_class($score);
                
                echo '<div class="page-card">';
                echo '<h4>' . htmlspecialchars($item['page']['title']) . '</h4>';
                echo '<div class="score ' . $scoreClass . '">' . $score . '%</div>';
                echo '<div class="progress-bar"><div class="progress-fill ' . $scoreClass . '" style="width: ' . $score . '%;"></div></div>';
                echo '<div style="font-size: 12px; color: #6b7280; margin-top: 8px;">';
                echo count($item['analysis']['passed']) . ' OK / ';
                echo count($item['analysis']['warnings']) . ' warnings / ';
                echo count($item['analysis']['issues']) . ' issues';
                echo '</div>';
                echo '</div>';
            }
            echo '</div>';
        }
    }
}

# ============================================
# SETTINGS TAB CONTENT
# ============================================

function seomaster_settings_content() {
    $settings = seomaster_get_settings();
    
    ?>
    <form method="post" action="load.php?id=<?php echo SEOMASTER_ID; ?>&tab=settings">
        
        <div class="settings-section">
            <h3>Frontend Topbar Configuration</h3>
            
            <div class="setting-row">
                <div class="setting-label">
                    <label for="enabled">Enable SEO Topbar</label>
                    <p class="description">Show SEO analysis bar on frontend when logged in</p>
                </div>
                <div class="setting-control">
                    <label class="switch">
                        <input type="checkbox" name="enabled" id="enabled" <?php echo $settings['enabled'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
            
            <div class="setting-row">
                <div class="setting-label">
                    <label for="position">Topbar Position</label>
                    <p class="description">Choose where to display the SEO analysis bar</p>
                </div>
                <div class="setting-control">
                    <select name="position" id="position" class="setting-select">
                        <?php
                        $positions = array(
                            'top' => 'Top - Fixed at page top',
                            'bottom' => 'Bottom - Fixed at page bottom',
                            'left' => 'Left - Sidebar on left',
                            'right' => 'Right - Sidebar on right',
                            'float' => 'Float - Bottom right corner'
                        );
                        
                        foreach ($positions as $value => $label) {
                            $selected = ($settings['position'] == $value) ? 'selected' : '';
                            echo '<option value="' . $value . '" ' . $selected . '>' . $label . '</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="setting-row">
                <div class="setting-label">
                    <label for="show_details_default">Show Details by Default</label>
                    <p class="description">Expand detailed analysis automatically</p>
                </div>
                <div class="setting-control">
                    <label class="switch">
                        <input type="checkbox" name="show_details_default" id="show_details_default" <?php echo $settings['show_details_default'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>
        
        <div class="settings-actions">
            <button type="submit" name="save_seomaster_settings" class="btn-primary">💾 Save Settings</button>
        </div>
    </form>
    <?php
}

function seomaster_display_page_analysis($page_data, $analysis) {
    $score = $analysis['score'];
    $scoreClass = seomaster_get_score_class($score);
    
    echo '<div class="seo-section">';
    echo '<h3>' . htmlspecialchars($page_data['title']) . '</h3>';
    echo '<div class="seo-score ' . $scoreClass . '">' . $score . '%</div>';
    echo '<div class="progress-bar"><div class="progress-fill ' . $scoreClass . '" style="width: ' . $score . '%;"></div></div>';
    
    echo '<div class="stats-grid">';
    echo '<div class="stat-item"><strong>' . $analysis['stats']['word_count'] . '</strong><span>Words</span></div>';
    echo '<div class="stat-item"><strong>' . $analysis['stats']['images_count'] . '</strong><span>Images</span></div>';
    echo '<div class="stat-item"><strong>' . $analysis['stats']['h1_count'] . '</strong><span>H1</span></div>';
    echo '<div class="stat-item"><strong>' . $analysis['stats']['h2_count'] . '</strong><span>H2</span></div>';
    echo '<div class="stat-item"><strong>' . $analysis['stats']['links_count'] . '</strong><span>Links</span></div>';
    echo '</div>';
    echo '</div>';
    
    if (!empty($analysis['passed'])) {
        echo '<div class="seo-section"><h3>Passed (' . count($analysis['passed']) . ')</h3>';
        foreach ($analysis['passed'] as $item) {
            echo '<div class="seo-item"><span class="seo-status status-ok">OK</span><div>' . htmlspecialchars($item) . '</div></div>';
        }
        echo '</div>';
    }
    
    if (!empty($analysis['warnings'])) {
        echo '<div class="seo-section"><h3>Warnings (' . count($analysis['warnings']) . ')</h3>';
        foreach ($analysis['warnings'] as $item) {
            echo '<div class="seo-item"><span class="seo-status status-warning">WARNING</span><div>' . htmlspecialchars($item) . '</div></div>';
        }
        echo '</div>';
    }
    
    if (!empty($analysis['issues'])) {
        echo '<div class="seo-section"><h3>Issues (' . count($analysis['issues']) . ')</h3>';
        foreach ($analysis['issues'] as $item) {
            echo '<div class="seo-item"><span class="seo-status status-error">ERROR</span><div>' . htmlspecialchars($item) . '</div></div>';
        }
        echo '</div>';
    }
    
    if (!empty($analysis['recommendations'])) {
        echo '<div class="recommendations"><h4>Recommendations</h4><ul style="margin: 10px 0; padding-left: 20px;">';
        foreach ($analysis['recommendations'] as $item) {
            echo '<li>' . htmlspecialchars($item) . '</li>';
        }
        echo '</ul></div>';
    }
}

# ============================================
# SETTINGS FUNCTIONS
# ============================================

function seomaster_get_settings() {
    $defaults = array(
        'position' => 'top',
        'enabled' => true,
        'show_details_default' => false
    );
    
    if (!file_exists(SEOMASTER_FILE)) {
        return $defaults;
    }
    
    $json = @file_get_contents(SEOMASTER_FILE);
    $settings = json_decode($json, true);
    
    return is_array($settings) ? array_merge($defaults, $settings) : $defaults;
}

function seomaster_save_settings($settings) {
    return file_put_contents(SEOMASTER_FILE, json_encode($settings, JSON_PRETTY_PRINT));
}

function seomaster_admin_header() {
    // Not needed anymore - styles are inline
}

# ============================================
# LIVE EDITOR PANEL (Backend - content, meta, metad only)
# ============================================

function seomaster_edit_panel() {
    ?>
    <div class="seo-live-panel">
        <div class="seo-live-header">
            <h3>Live SEO Analysis</h3>
            <div class="seo-live-score-container">
                <div class="seo-live-score" id="seo-live-score">--</div>
                <div class="seo-live-label">Score</div>
            </div>
        </div>
        
        <div class="seo-live-stats">
            <div class="seo-live-stat">
                <strong id="stat-words">--</strong>
                <span>Words</span>
            </div>
            <div class="seo-live-stat">
                <strong id="stat-title-length">--</strong>
                <span>Title</span>
            </div>
            <div class="seo-live-stat">
                <strong id="stat-desc-length">--</strong>
                <span>Description</span>
            </div>
            <div class="seo-live-stat">
                <strong id="stat-h1">--</strong>
                <span>H1</span>
            </div>
            <div class="seo-live-stat">
                <strong id="stat-h2">--</strong>
                <span>H2</span>
            </div>
            <div class="seo-live-stat">
                <strong id="stat-images">--</strong>
                <span>Images</span>
            </div>
            <div class="seo-live-stat">
                <strong id="stat-links">--</strong>
                <span>Links</span>
            </div>
        </div>
        
        <div class="seo-live-sections">
            <div class="seo-live-section" id="section-passed" style="display:none;">
                <h4 class="status-ok">✓ Passed (<span class="count">0</span>)</h4>
                <div class="seo-live-items"></div>
            </div>
            
            <div class="seo-live-section" id="section-warnings" style="display:none;">
                <h4 class="status-warning">⚠ Warnings (<span class="count">0</span>)</h4>
                <div class="seo-live-items"></div>
            </div>
            
            <div class="seo-live-section" id="section-issues" style="display:none;">
                <h4 class="status-error">✖ Issues (<span class="count">0</span>)</h4>
                <div class="seo-live-items"></div>
            </div>
            
            <div class="seo-live-section" id="section-recommendations" style="display:none;">
                <h4>💡 Recommendations</h4>
                <div class="seo-live-items"></div>
            </div>
        </div>
        
        <button type="button" class="seo-refresh-btn" id="seo-refresh-btn">🔄 Refresh Analysis</button>
    </div>
    
    <style>
        .seo-live-panel {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .seo-live-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #6366f1;
        }
        
        .seo-live-header h3 {
            margin: 0;
            font-size: 18px;
            color: #1f2937;
        }
        
        .seo-live-score-container {
            text-align: center;
        }
        
        .seo-live-score {
            font-size: 36px;
            font-weight: bold;
            color: #6b7280;
            line-height: 1;
            transition: all 0.3s;
        }
        
        .seo-live-score.good { color: #10b981; }
        .seo-live-score.warning { color: #f59e0b; }
        .seo-live-score.bad { color: #ef4444; }
        
        .seo-live-label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            margin-top: 4px;
        }
        
        .seo-live-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .seo-live-stat {
            background: #f9fafb;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            border: 1px solid #e5e7eb;
            transition: all 0.2s;
        }
        
        .seo-live-stat:hover {
            border-color: #6366f1;
            box-shadow: 0 2px 8px rgba(99,102,241,0.1);
        }
        
        .seo-live-stat strong {
            display: block;
            font-size: 20px;
            color: #1f2937;
            margin-bottom: 4px;
            transition: all 0.2s;
        }
        
        .seo-live-stat span {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
        }
        
        .seo-live-sections {
            margin-bottom: 15px;
        }
        
        .seo-live-section {
            margin-bottom: 15px;
            background: #f9fafb;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .seo-live-section h4 {
            margin: 0;
            padding: 10px 15px;
            font-size: 14px;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            border-radius: 6px 6px 0 0;
        }
        
        .seo-live-section h4.status-ok { color: #065f46; background: #d1fae5; }
        .seo-live-section h4.status-warning { color: #92400e; background: #fef3c7; }
        .seo-live-section h4.status-error { color: #991b1b; background: #fee2e2; }
        
        .seo-live-items {
            padding: 10px 15px;
        }
        
        .seo-live-item {
            padding: 8px 0;
            font-size: 13px;
            color: #4b5563;
            border-bottom: 1px solid #e5e7eb;
            line-height: 1.5;
        }
        
        .seo-live-item:last-child {
            border-bottom: none;
        }
        
        .seo-refresh-btn {
            width: 100%;
            padding: 10px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .seo-refresh-btn:hover {
            background: #4f46e5;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        }
        
        .seo-refresh-btn:active {
            transform: translateY(0);
        }
        
        .seo-refresh-btn:disabled {
            background: #d1d5db;
            cursor: not-allowed;
            transform: none;
        }
        
        .seo-analyzing {
            animation: pulse 1.5s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
    
    <script>
    (function() {
        var analyzing = false;
        var analysisTimeout = null;
        
        function scheduleAnalysis() {
            clearTimeout(analysisTimeout);
            analysisTimeout = setTimeout(function() {
                performAnalysis();
            }, 800);
        }
        
        function performAnalysis() {
            if (analyzing) return;
            analyzing = true;
            
            var btn = document.getElementById('seo-refresh-btn');
            var scoreEl = document.getElementById('seo-live-score');
            if (btn) {
                btn.disabled = true;
                btn.textContent = '⏳ Analyzing...';
            }
            if (scoreEl) {
                scoreEl.classList.add('seo-analyzing');
            }
            
            var data = {
                title: getValue('post-title'),
                meta_keywords: getValue('post-metak'),
                meta_description: getValue('post-metad'),
                content: getEditorContent(),
                url: getValue('post-id')
            };
            
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'plugin_functions.php?seomaster_ajax=1', true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var result = JSON.parse(xhr.responseText);
                        updatePanel(result);
                    } catch(e) {
                        console.error('SEO Master: Parse error', e);
                    }
                }
                analyzing = false;
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '🔄 Refresh Analysis';
                }
                if (scoreEl) {
                    scoreEl.classList.remove('seo-analyzing');
                }
            };
            
            xhr.onerror = function() {
                analyzing = false;
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '🔄 Refresh Analysis';
                }
                if (scoreEl) {
                    scoreEl.classList.remove('seo-analyzing');
                }
            };
            
            xhr.send(JSON.stringify(data));
        }
        
        function getValue(id) {
            var el = document.getElementById(id);
            return el ? el.value : '';
        }
        
        function getEditorContent() {
            if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['post-content']) {
                return CKEDITOR.instances['post-content'].getData();
            }
            var textarea = document.getElementById('post-content');
            return textarea ? textarea.value : '';
        }
        
        function updatePanel(result) {
            if (!result || typeof result.score === 'undefined') return;
            
            var scoreEl = document.getElementById('seo-live-score');
            scoreEl.textContent = result.score + '%';
            scoreEl.className = 'seo-live-score ' + result.scoreClass;
            
            if (result.stats) {
                updateStat('stat-words', result.stats.word_count);
                updateStat('stat-title-length', result.stats.title_length);
                updateStat('stat-desc-length', result.stats.desc_length);
                updateStat('stat-h1', result.stats.h1_count);
                updateStat('stat-h2', result.stats.h2_count);
                updateStat('stat-images', result.stats.images_count);
                updateStat('stat-links', result.stats.links_count);
            }
            
            updateSection('passed', result.passed, 'status-ok');
            updateSection('warnings', result.warnings, 'status-warning');
            updateSection('issues', result.issues, 'status-error');
            updateSection('recommendations', result.recommendations, '');
        }
        
        function updateStat(id, value) {
            var el = document.getElementById(id);
            if (el) {
                var oldValue = parseInt(el.textContent) || 0;
                if (oldValue !== value) {
                    el.style.transform = 'scale(1.2)';
                    el.style.color = '#6366f1';
                    setTimeout(function() {
                        el.style.transform = 'scale(1)';
                        el.style.color = '#1f2937';
                    }, 300);
                }
                el.textContent = value || 0;
            }
        }
        
        function updateSection(id, items, statusClass) {
            var section = document.getElementById('section-' + id);
            if (!section) return;
            
            if (!items || items.length === 0) {
                section.style.display = 'none';
                return;
            }
            
            section.style.display = 'block';
            
            var count = section.querySelector('.count');
            if (count) count.textContent = items.length;
            
            var itemsContainer = section.querySelector('.seo-live-items');
            itemsContainer.innerHTML = '';
            
            items.forEach(function(item) {
                var div = document.createElement('div');
                div.className = 'seo-live-item';
                div.textContent = item;
                itemsContainer.appendChild(div);
            });
        }
        
        document.getElementById('seo-refresh-btn').addEventListener('click', performAnalysis);
        
        var watchFields = ['post-title', 'post-metak', 'post-metad'];
        watchFields.forEach(function(id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', scheduleAnalysis);
                el.addEventListener('change', scheduleAnalysis);
                el.addEventListener('blur', scheduleAnalysis);
            }
        });
        
        if (typeof CKEDITOR !== 'undefined') {
            CKEDITOR.on('instanceReady', function(e) {
                if (e.editor.name === 'post-content') {
                    e.editor.on('change', scheduleAnalysis);
                    e.editor.on('blur', scheduleAnalysis);
                }
            });
        } else {
            var contentEl = document.getElementById('post-content');
            if (contentEl) {
                contentEl.addEventListener('input', scheduleAnalysis);
                contentEl.addEventListener('change', scheduleAnalysis);
            }
        }
        
        setTimeout(performAnalysis, 500);
    })();
    </script>
    <?php
}

# ============================================
# AJAX HANDLER - Backend analysis
# ============================================

function seomaster_ajax_analyze() {
    header('Content-Type: application/json');
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        echo json_encode(array('error' => 'Invalid data'));
        return;
    }
    
    $analysis = seomaster_analyze_editor_data($data);
    echo json_encode($analysis);
}

function seomaster_analyze_editor_data($data) {
    $issues = $passed = $warnings = $recommendations = array();
    
    $title = isset($data['title']) ? $data['title'] : '';
    $meta_keywords = isset($data['meta_keywords']) ? $data['meta_keywords'] : '';
    $meta_description = isset($data['meta_description']) ? $data['meta_description'] : '';
    $content = isset($data['content']) ? $data['content'] : '';
    $url = isset($data['url']) ? $data['url'] : '';
    
    # Title analysis
    $title_length = mb_strlen($title);
    if (empty($title)) {
        $issues[] = 'Title is empty';
    } elseif ($title_length < 30) {
        $issues[] = 'Title too short (' . $title_length . ' chars) - minimum 30';
    } elseif ($title_length > 70) {
        $warnings[] = 'Title too long (' . $title_length . ' chars) - may be truncated';
    } else {
        $passed[] = 'Title length optimal (' . $title_length . ' chars)';
    }
    
    # Meta keywords
    if (!empty($meta_keywords)) {
        $keywords_array = array_filter(array_map('trim', explode(',', $meta_keywords)));
        $keywords_count = count($keywords_array);
        if ($keywords_count > 0) {
            $passed[] = 'Meta keywords present (' . $keywords_count . ' keywords)';
        }
    } else {
        $warnings[] = 'Meta keywords empty';
    }
    
    # Meta description
    $desc_length = mb_strlen($meta_description);
    if (empty($meta_description)) {
        $issues[] = 'Meta description missing';
        $recommendations[] = 'Add meta description (150-160 characters)';
    } elseif ($desc_length < 120) {
        $warnings[] = 'Meta description short (' . $desc_length . ' chars)';
    } elseif ($desc_length > 160) {
        $warnings[] = 'Meta description long (' . $desc_length . ' chars)';
    } else {
        $passed[] = 'Meta description optimal (' . $desc_length . ' chars)';
    }
    
    # URL/Slug
    $url_length = strlen($url);
    if ($url_length > 75) {
        $warnings[] = 'URL is long (' . $url_length . ' chars) - keep under 75';
    } elseif (!empty($url)) {
        $passed[] = 'URL length good';
    }
    
    if (!empty($url) && preg_match('/[^a-z0-9\-_]/', $url)) {
        $warnings[] = 'URL contains special characters - use lowercase and hyphens';
    } elseif (!empty($url)) {
        $passed[] = 'URL structure clean';
    }
    
    # Heading analysis
    $h1_count = preg_match_all('/<h1[^>]*>(.*?)<\/h1>/is', $content);
    $h2_count = preg_match_all('/<h2[^>]*>(.*?)<\/h2>/is', $content);
    $h3_count = preg_match_all('/<h3[^>]*>(.*?)<\/h3>/is', $content);
    
    if ($h1_count == 0) {
        $issues[] = 'No H1 heading found in content';
        $recommendations[] = 'Add exactly one H1 heading with primary keyword';
    } elseif ($h1_count > 1) {
        $warnings[] = 'Multiple H1 headings (' . $h1_count . ') - use only one';
    } else {
        $passed[] = 'One H1 heading - correct';
    }
    
    if ($h2_count == 0) {
        $warnings[] = 'No H2 headings - add subheadings';
    } else {
        $passed[] = 'H2 headings present (' . $h2_count . ')';
    }
    
    # Image analysis
    preg_match_all('/<img[^>]+>/i', $content, $images);
    $images_count = count($images[0]);
    $images_without_alt = 0;
    
    if ($images_count > 0) {
        foreach ($images[0] as $img) {
            if (!preg_match('/alt=["\']([^"\']*)["\']/', $img)) {
                $images_without_alt++;
            }
        }
        
        if ($images_without_alt == 0) {
            $passed[] = 'All images have ALT attributes';
        } else {
            $issues[] = $images_without_alt . ' images missing ALT text';
            $recommendations[] = 'Add descriptive ALT text to all images';
        }
    }
    
    # Link analysis
    $links_count = preg_match_all('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/i', $content);
    
    if ($links_count == 0) {
        $warnings[] = 'No links found - consider adding internal links';
    } else {
        $passed[] = 'Links present (' . $links_count . ')';
    }
    
    # Content length
    $content_text = strip_tags($content);
    $content_text = preg_replace('/\s+/', ' ', trim($content_text));
    $word_count = str_word_count($content_text);
    
    if ($word_count < 300) {
        $issues[] = 'Content too short (' . $word_count . ' words) - minimum 300';
        $recommendations[] = 'Expand content to at least 500 words';
    } elseif ($word_count < 500) {
        $warnings[] = 'Content could be longer (' . $word_count . ' words)';
    } else {
        $passed[] = 'Content length adequate (' . $word_count . ' words)';
    }
    
    # Keyword in content
    if (!empty($title) && !empty($content_text)) {
        $title_in_content = stripos($content_text, $title) !== false;
        if ($title_in_content) {
            $passed[] = 'Page title appears in content';
        } else {
            $warnings[] = 'Page title not found in content';
        }
    }
    
    # Paragraph check
    $paragraphs = preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $content);
    if ($paragraphs > 0) {
        $passed[] = 'Content formatted with paragraphs';
    } elseif ($word_count > 100) {
        $warnings[] = 'Content not properly formatted with paragraphs';
    }
    
    # List usage
    $lists = preg_match_all('/<(ul|ol)[^>]*>/i', $content);
    if ($lists > 0) {
        $passed[] = 'Lists used for better readability';
    }
    
    # Calculate score
    $total_checks = count($passed) + count($warnings) + count($issues);
    $score = $total_checks > 0 ? round((count($passed) / $total_checks) * 100) : 0;
    
    if ($score >= 80) {
        $scoreClass = 'good';
    } elseif ($score >= 60) {
        $scoreClass = 'warning';
    } else {
        $scoreClass = 'bad';
    }
    
    return array(
        'score' => $score,
        'scoreClass' => $scoreClass,
        'passed' => $passed,
        'warnings' => $warnings,
        'issues' => $issues,
        'recommendations' => $recommendations,
        'stats' => array(
            'word_count' => $word_count,
            'images_count' => $images_count,
            'h1_count' => $h1_count,
            'h2_count' => $h2_count,
            'h3_count' => $h3_count,
            'links_count' => $links_count,
            'title_length' => $title_length,
            'desc_length' => $desc_length
        )
    );
}

# ============================================
# FRONTEND TOPBAR
# ============================================

function seomaster_get_full_page_html($slug) {
    global $SITEURL;
    
    $url = $SITEURL . ($slug == 'index' ? '' : $slug);
    
    $context = stream_context_create(array(
        'http' => array(
            'timeout' => 10,
            'user_agent' => 'SEO-Master-Plugin/4.4'
        )
    ));
    
    $html = @file_get_contents($url, false, $context);
    
    return $html !== false ? $html : false;
}

function seomaster_analyze_full_page($slug, $siteurl) {
    $page_data = seomaster_get_page_data($slug);
    
    if (!$page_data) {
        return false;
    }
    
    $html = seomaster_get_full_page_html($slug);
    
    $issues = $passed = $warnings = $recommendations = array();
    
    if ($html) {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();
        
        $xpath = new DOMXPath($dom);
        
        # Title
        $titleNodes = $xpath->query('//title');
        $title = $titleNodes->length > 0 ? trim($titleNodes->item(0)->nodeValue) : '';
        $title_length = mb_strlen($title);
        
        if (empty($title)) {
            $issues[] = 'Missing page title';
            $recommendations[] = 'Add a descriptive title tag (50-60 characters)';
        } elseif ($title_length < 30) {
            $issues[] = 'Title too short (' . $title_length . ' chars) - minimum 30 recommended';
        } elseif ($title_length > 70) {
            $warnings[] = 'Title too long (' . $title_length . ' chars) - may be truncated';
        } else {
            $passed[] = 'Title length optimal (' . $title_length . ' chars)';
        }
        
        # Meta description
        $metaDesc = $xpath->query('//meta[@name="description"]');
        $description = $metaDesc->length > 0 ? trim($metaDesc->item(0)->getAttribute('content')) : '';
        $desc_length = mb_strlen($description);
        
        if (empty($description)) {
            $issues[] = 'Missing meta description';
            $recommendations[] = 'Add meta description (150-160 characters)';
        } elseif ($desc_length < 120) {
            $warnings[] = 'Meta description short (' . $desc_length . ' chars)';
        } elseif ($desc_length > 160) {
            $warnings[] = 'Meta description long (' . $desc_length . ' chars)';
        } else {
            $passed[] = 'Meta description optimal (' . $desc_length . ' chars)';
        }
        
        # Meta keywords
        $metaKeywords = $xpath->query('//meta[@name="keywords"]');
        if ($metaKeywords->length > 0) {
            $keywords = trim($metaKeywords->item(0)->getAttribute('content'));
            if (!empty($keywords)) {
                $passed[] = 'Meta keywords present';
            }
        }
        
        # Canonical URL
        $canonical = $xpath->query('//link[@rel="canonical"]');
        if ($canonical->length > 0) {
            $canonicalUrl = $canonical->item(0)->getAttribute('href');
            $passed[] = 'Canonical URL set';
            
            if (!preg_match('/^https?:\/\//', $canonicalUrl)) {
                $warnings[] = 'Canonical URL should be absolute';
            }
        } else {
            $warnings[] = 'Missing canonical URL';
            $recommendations[] = 'Add canonical tag to prevent duplicate content';
        }
        
        # Robots meta
        $robotsMeta = $xpath->query('//meta[@name="robots"]');
        if ($robotsMeta->length > 0) {
            $robotsContent = $robotsMeta->item(0)->getAttribute('content');
            if (stripos($robotsContent, 'noindex') !== false) {
                $warnings[] = 'Page set to NOINDEX - will not appear in search';
            } else {
                $passed[] = 'Robots meta configured';
            }
        }
        
        # Open Graph
        $ogTitle = $xpath->query('//meta[@property="og:title"]');
        $ogDesc = $xpath->query('//meta[@property="og:description"]');
        $ogImage = $xpath->query('//meta[@property="og:image"]');
        
        $ogCount = 0;
        if ($ogTitle->length > 0) $ogCount++;
        if ($ogDesc->length > 0) $ogCount++;
        if ($ogImage->length > 0) $ogCount++;
        
        if ($ogCount >= 3) {
            $passed[] = 'Open Graph tags complete (social media ready)';
        } elseif ($ogCount > 0) {
            $warnings[] = 'Incomplete Open Graph tags (' . $ogCount . '/3)';
            $recommendations[] = 'Add all Open Graph tags: title, description, image';
        } else {
            $warnings[] = 'No Open Graph tags';
            $recommendations[] = 'Add Open Graph tags for social sharing';
        }
        
        # Twitter Card
        $twitterCard = $xpath->query('//meta[@name="twitter:card"]');
        if ($twitterCard->length > 0) {
            $passed[] = 'Twitter Card tags present';
        }
        
        # Structured data
        $jsonLd = $xpath->query('//script[@type="application/ld+json"]');
        if ($jsonLd->length > 0) {
            $passed[] = 'Structured data (JSON-LD) found';
        } else {
            $warnings[] = 'No structured data';
            $recommendations[] = 'Add Schema.org markup for rich snippets';
        }
        
        # Language attribute
        $htmlNode = $xpath->query('//html')->item(0);
        if ($htmlNode && $htmlNode->hasAttribute('lang')) {
            $lang = $htmlNode->getAttribute('lang');
            $passed[] = 'Language attribute set (' . $lang . ')';
        } else {
            $warnings[] = 'Missing lang attribute';
            $recommendations[] = 'Add lang attribute for accessibility';
        }
        
        # Viewport
        $viewport = $xpath->query('//meta[@name="viewport"]');
        if ($viewport->length > 0) {
            $passed[] = 'Viewport meta tag present (mobile-friendly)';
        } else {
            $issues[] = 'Missing viewport meta - critical for mobile';
            $recommendations[] = 'Add viewport meta tag';
        }
        
        # Charset
        $charset = $xpath->query('//meta[@charset]');
        if ($charset->length > 0) {
            $passed[] = 'Character encoding declared';
        } else {
            $charsetHttpEquiv = $xpath->query('//meta[@http-equiv="Content-Type"]');
            if ($charsetHttpEquiv->length > 0) {
                $passed[] = 'Character encoding declared';
            } else {
                $warnings[] = 'No charset declared';
            }
        }
        
        # Favicon
        $favicon = $xpath->query('//link[@rel="icon" or @rel="shortcut icon"]');
        if ($favicon->length > 0) {
            $passed[] = 'Favicon configured';
        } else {
            $warnings[] = 'No favicon link';
        }
        
        # HTTPS
        if (stripos($siteurl, 'https://') === 0) {
            $passed[] = 'Site uses HTTPS (secure)';
        } else {
            $issues[] = 'Site not using HTTPS - security issue';
            $recommendations[] = 'Migrate to HTTPS';
        }
        
        # Headings
        $h1_count = $xpath->query('//h1')->length;
        $h2_count = $xpath->query('//h2')->length;
        $h3_count = $xpath->query('//h3')->length;
        $h4_count = $xpath->query('//h4')->length;
        
        if ($h1_count == 0) {
            $issues[] = 'Missing H1 heading';
            $recommendations[] = 'Add exactly one H1 heading with primary keyword';
        } elseif ($h1_count > 1) {
            $warnings[] = 'Multiple H1 headings (' . $h1_count . ') - use only one';
        } else {
            $passed[] = 'One H1 heading - correct structure';
        }
        
        if ($h2_count == 0) {
            $warnings[] = 'No H2 headings - add subheadings';
        } else {
            $passed[] = 'H2 headings present (' . $h2_count . ')';
        }
        
        # Images
        $images = $xpath->query('//img');
        $images_count = $images->length;
        $images_without_alt = 0;
        
        foreach ($images as $img) {
            $alt = $img->getAttribute('alt');
            if (empty($alt)) {
                $images_without_alt++;
            }
        }
        
        if ($images_count > 0) {
            if ($images_without_alt == 0) {
                $passed[] = 'All images have ALT attributes';
            } else {
                $issues[] = $images_without_alt . ' images missing ALT text (of ' . $images_count . ')';
                $recommendations[] = 'Add descriptive ALT text to all images';
            }
        } else {
            $warnings[] = 'No images found - visual content improves engagement';
        }
        
        # Links
        $links = $xpath->query('//a[@href]');
        $links_count = $links->length;
        $internal_links = 0;
        $external_links = 0;
        
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            
            if (preg_match('/^https?:\/\//i', $href)) {
                if (strpos($href, $siteurl) !== false) {
                    $internal_links++;
                } else {
                    $external_links++;
                }
            } elseif (!empty($href) && $href[0] !== '#') {
                $internal_links++;
            }
        }
        
        if ($links_count == 0) {
            $warnings[] = 'No links found';
        } else {
            $passed[] = 'Links found (' . $links_count . ' total)';
        }
        
        if ($internal_links > 0) {
            $passed[] = 'Internal links present (' . $internal_links . ')';
        }
        
        if ($external_links > 0) {
            $passed[] = 'External links present (' . $external_links . ')';
        }
    }
    
    # Word count from content only
    $content = $page_data['content'];
    $content_text = strip_tags($content);
    $content_text = preg_replace('/\s+/', ' ', trim($content_text));
    $word_count = str_word_count($content_text);
    
    if ($word_count < 300) {
        $issues[] = 'Content too thin (' . $word_count . ' words) - minimum 300 recommended';
        $recommendations[] = 'Expand content to at least 500 words';
    } elseif ($word_count < 500) {
        $warnings[] = 'Content could be longer (' . $word_count . ' words)';
    } else {
        $passed[] = 'Content length adequate (' . $word_count . ' words)';
    }
    
    # URL structure
    $urlLength = strlen($slug);
    if ($urlLength > 75) {
        $warnings[] = 'URL is long (' . $urlLength . ' chars) - keep under 75';
    } else {
        $passed[] = 'URL length optimal';
    }
    
    if (preg_match('/[^a-z0-9\-_\/]/', $slug)) {
        $warnings[] = 'URL contains special characters - use lowercase and hyphens';
    } else {
        $passed[] = 'URL structure clean (lowercase, hyphens)';
    }
    
    # Calculate score
    $total_checks = count($passed) + count($warnings) + count($issues);
    $score = $total_checks > 0 ? round((count($passed) / $total_checks) * 100) : 0;
    
    return array(
        'score' => $score,
        'passed' => $passed,
        'warnings' => $warnings,
        'issues' => $issues,
        'recommendations' => $recommendations,
        'stats' => array(
            'word_count' => $word_count,
            'images_count' => isset($images_count) ? $images_count : 0,
            'h1_count' => isset($h1_count) ? $h1_count : 0,
            'h2_count' => isset($h2_count) ? $h2_count : 0,
            'h3_count' => isset($h3_count) ? $h3_count : 0,
            'h4_count' => isset($h4_count) ? $h4_count : 0,
            'links_count' => isset($links_count) ? $links_count : 0,
            'internal_links' => isset($internal_links) ? $internal_links : 0,
            'external_links' => isset($external_links) ? $external_links : 0,
            'title_length' => isset($title_length) ? $title_length : 0,
            'desc_length' => isset($desc_length) ? $desc_length : 0,
            'paragraphs' => 0
        )
    );
}

function seomaster_frontend_topbar() {
    global $SITEURL, $url;
    
    if (!cookie_check()) {
        return;
    }
    
    $settings = seomaster_get_settings();
    if (!$settings['enabled']) {
        return;
    }
    
    $current_slug = !empty($url) ? $url : 'index';
    $analysis = seomaster_analyze_full_page($current_slug, $SITEURL);
    
    if (!$analysis) {
        return;
    }
    
    $score = $analysis['score'];
    $scoreClass = seomaster_get_score_class($score);
    $position = $settings['position'];
    $showDetails = $settings['show_details_default'] ? 'active' : '';
    
    ?>
    <style>
        #seo-topbar {
            position: fixed;
            background: #ffffff;
            color: #1f2937;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            z-index: 999999;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            transition: all 0.3s;
            border: 1px solid #e5e7eb;
        }
        
        #seo-topbar * { box-sizing: border-box; }
        
        #seo-topbar.position-top {
            top: 0; left: 0; right: 0;
            border-top: 3px solid #6366f1;
        }
        
        #seo-topbar.position-bottom {
            bottom: 0; left: 0; right: 0;
            border-bottom: 3px solid #6366f1;
        }
        
        #seo-topbar.position-left {
            top: 0; left: 0; bottom: 0;
            width: 320px; overflow-y: auto;
            border-left: 3px solid #6366f1;
        }
        
        #seo-topbar.position-right {
            top: 0; right: 0; bottom: 0;
            width: 320px; overflow-y: auto;
            border-right: 3px solid #6366f1;
        }
        
        #seo-topbar.position-float {
            bottom: 20px; right: 20px;
            width: 420px; max-height: 80vh;
            border-radius: 12px;
            border: 2px solid #6366f1;
            overflow: hidden;
        }
        
        #seo-topbar-inner {
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f1ff 100%);
        }
        
        #seo-topbar.position-left #seo-topbar-inner,
        #seo-topbar.position-right #seo-topbar-inner,
        #seo-topbar.position-float #seo-topbar-inner {
            flex-direction: column;
            align-items: stretch;
        }
        
        #seo-topbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        #seo-topbar-title {
            font-weight: 600;
            font-size: 14px;
            color: #6366f1;
        }
        
        #seo-topbar-score {
            display: flex;
            align-items: center;
            gap: 8px;
            background: white;
            padding: 6px 14px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(99,102,241,0.1);
            border: 1px solid #e0e7ff;
        }
        
        #seo-topbar-score-value {
            font-size: 22px;
            font-weight: bold;
        }
        
        #seo-topbar-score-value.good { color: #10b981; }
        #seo-topbar-score-value.warning { color: #f59e0b; }
        #seo-topbar-score-value.bad { color: #ef4444; }
        
        #seo-topbar-stats {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        #seo-topbar.position-left #seo-topbar-stats,
        #seo-topbar.position-right #seo-topbar-stats,
        #seo-topbar.position-float #seo-topbar-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
        }
        
        .seo-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
            background: white;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            min-width: 55px;
        }
        
        .seo-stat-value {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
        }
        
        .seo-stat-label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
        }
        
        #seo-topbar-right {
            display: flex;
            gap: 6px;
        }
        
        .seo-btn {
            background: white;
            border: 1px solid #d1d5db;
            color: #374151;
            padding: 5px 11px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .seo-btn:hover {
            background: #f9fafb;
            border-color: #6366f1;
            color: #6366f1;
        }
        
        .seo-btn.active {
            background: #6366f1;
            color: white;
        }
        
        #seo-topbar-close {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            padding: 0;
            transition: all 0.2s;
        }
        
        #seo-topbar-close:hover {
            background: #fecaca;
            transform: rotate(90deg);
        }
        
        #seo-topbar-details {
            padding: 15px 18px;
            display: none;
            background: white;
            border-top: 1px solid #e5e7eb;
            max-height: 400px;
            overflow-y: auto;
        }
        
        #seo-topbar.position-float #seo-topbar-details {
            max-height: 50vh;
        }
        
        #seo-topbar-details.active {
            display: block;
        }
        
        .seo-detail-box {
            background: #f9fafb;
            padding: 12px;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            margin-bottom: 10px;
        }
        
        .seo-detail-box:last-child {
            margin-bottom: 0;
        }
        
        .seo-detail-box h4 {
            margin: 0 0 8px 0;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }
        
        .seo-detail-item {
            padding: 5px 0;
            font-size: 12px;
            color: #4b5563;
            line-height: 1.4;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .seo-detail-item:last-child {
            border-bottom: none;
        }
        
        body.seo-topbar-top { padding-top: 62px !important; }
        body.seo-topbar-bottom { padding-bottom: 62px !important; }
        body.seo-topbar-left { padding-left: 320px !important; }
        body.seo-topbar-right { padding-right: 320px !important; }
        
        @media (max-width: 768px) {
            #seo-topbar.position-left,
            #seo-topbar.position-right {
                width: 100%; height: auto;
                top: 0; left: 0; right: 0; bottom: auto;
            }
            #seo-topbar.position-float {
                bottom: 10px; right: 10px; left: 10px;
                width: auto;
            }
            body.seo-topbar-left,
            body.seo-topbar-right {
                padding-left: 0 !important;
                padding-right: 0 !important;
                padding-top: 62px !important;
            }
        }
    </style>
    
    <div id="seo-topbar" class="position-<?php echo $position; ?>">
        <div id="seo-topbar-inner">
            <div id="seo-topbar-left">
                <div id="seo-topbar-title">SEO Analysis</div>
                <div id="seo-topbar-score">
                    <span id="seo-topbar-score-value" class="<?php echo $scoreClass; ?>"><?php echo $score; ?>%</span>
                    <span style="color: #6b7280; font-size: 11px;">Score</span>
                </div>
            </div>
            
            <div id="seo-topbar-stats">
                <div class="seo-stat">
                    <span class="seo-stat-value"><?php echo $analysis['stats']['word_count']; ?></span>
                    <span class="seo-stat-label">Words</span>
                </div>
                <div class="seo-stat">
                    <span class="seo-stat-value"><?php echo $analysis['stats']['h1_count']; ?></span>
                    <span class="seo-stat-label">H1</span>
                </div>
                <div class="seo-stat">
                    <span class="seo-stat-value"><?php echo $analysis['stats']['h2_count']; ?></span>
                    <span class="seo-stat-label">H2</span>
                </div>
                <div class="seo-stat">
                    <span class="seo-stat-value"><?php echo $analysis['stats']['images_count']; ?></span>
                    <span class="seo-stat-label">Images</span>
                </div>
                <div class="seo-stat">
                    <span class="seo-stat-value"><?php echo $analysis['stats']['links_count']; ?></span>
                    <span class="seo-stat-label">Links</span>
                </div>
            </div>
            
            <div id="seo-topbar-right">
                <button class="seo-btn <?php echo $showDetails; ?>" id="seo-topbar-toggle" onclick="toggleSEODetails()">Details</button>
                <button id="seo-topbar-close" onclick="closeSEOTopbar()">&times;</button>
            </div>
        </div>
        
        <div id="seo-topbar-details" class="<?php echo $showDetails; ?>">
            <?php if (!empty($analysis['passed'])): ?>
            <div class="seo-detail-box">
                <h4>Passed (<?php echo count($analysis['passed']); ?>)</h4>
                <?php foreach ($analysis['passed'] as $item): ?>
                <div class="seo-detail-item"><?php echo htmlspecialchars($item); ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($analysis['warnings'])): ?>
            <div class="seo-detail-box">
                <h4>Warnings (<?php echo count($analysis['warnings']); ?>)</h4>
                <?php foreach ($analysis['warnings'] as $item): ?>
                <div class="seo-detail-item"><?php echo htmlspecialchars($item); ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($analysis['issues'])): ?>
            <div class="seo-detail-box">
                <h4>Issues (<?php echo count($analysis['issues']); ?>)</h4>
                <?php foreach ($analysis['issues'] as $item): ?>
                <div class="seo-detail-item"><?php echo htmlspecialchars($item); ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($analysis['recommendations'])): ?>
            <div class="seo-detail-box">
                <h4>Recommendations</h4>
                <?php foreach ($analysis['recommendations'] as $item): ?>
                <div class="seo-detail-item"><?php echo htmlspecialchars($item); ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        (function() {
            document.body.classList.add('seo-topbar-<?php echo $position; ?>');
            
            window.toggleSEODetails = function() {
                var details = document.getElementById('seo-topbar-details');
                var btn = document.getElementById('seo-topbar-toggle');
                details.classList.toggle('active');
                btn.classList.toggle('active');
            };
            
            window.closeSEOTopbar = function() {
                document.getElementById('seo-topbar').style.display = 'none';
                document.body.className = document.body.className.replace(/seo-topbar-\w+/, '');
            };
        })();
    </script>
    <?php
}

# ============================================
# HELPER FUNCTIONS
# ============================================

function seomaster_get_pages_data() {
    $pages = array();
    $dir = GSDATAPAGESPATH;
    
    if (!is_dir($dir)) return $pages;
    
    $files = getFiles($dir);
    if (empty($files)) return $pages;
    
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) == 'xml') {
            $xml = getXML($dir . $file);
            if ($xml) {
                $pages[] = array(
                    'slug' => (string)$xml->url,
                    'title' => (string)$xml->title
                );
            }
        }
    }
    
    return $pages;
}

function seomaster_get_page_data($slug) {
    $file = GSDATAPAGESPATH . $slug . '.xml';
    if (!file_exists($file)) return false;
    
    $xml = getXML($file);
    if (!$xml) return false;
    
    return array(
        'title' => (string)$xml->title,
        'slug' => (string)$xml->url,
        'meta_keywords' => (string)$xml->meta,
        'meta_description' => (string)$xml->metad,
        'content' => (string)$xml->content
    );
}

function seomaster_get_score_class($score) {
    if ($score >= 80) return 'good';
    if ($score >= 60) return 'warning';
    return 'bad';
}
