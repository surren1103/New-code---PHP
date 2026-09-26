<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout.php");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

$bs_c_logo_url_path='img/global_images/'.ADMIN_IMAGE;
$c_name=explode(' ',ADMIN_TITLE);

$c_name_details='';
/*if(file_exists($bs_c_logo_url_path) && ADMIN_IMAGE)
{
$c_name_details="<img src='$bs_c_logo_url_path' height='40' />";
} */
$count=0;
foreach($c_name as $key =>$value)
{
if($count%2==1)
$c_name_details.='<span>'.$value.'</span> ';
else
$c_name_details.=$value.' ';
$count++;
}
?>
<header class="header black-bg erp-header">

    <!-- Left: menu toggle + brand -->
    <div class="erp-header-left">
        <button type="button" id="erpSidebarToggle" class="erp-sidebar-toggle"
                aria-label="Toggle navigation" aria-expanded="false" title="Toggle menu (Ctrl + B)">
            <i class="icon-reorder"></i>
        </button>
        <a href="dashboard.php" class="logo erp-logo"><?PHP echo $c_name_details ?></a>
    </div>

    <!-- Centre: in-page search -->
    <div class="erp-header-center edit_hidden">
        <div class="erp-global-search">
            <i class="icon-search"></i>
            <input class="search" id="innersearch" type="text" placeholder="Search this page..."
                autocomplete="off"
                onkeyup="searchPrompt(event, this.value, true, 'blue', 'yellow', 'innersearch', 'main-content')">
            <i id="innersearch_next" class="icon-arrow-right erp-search-next" style="display:none;" onclick="inner_search_goto()"></i>
            <kbd class="erp-search-hint">/</kbd>
            <input id="innersearch_index" type="hidden" value="0">
        </div>
    </div>

    <!-- Right: actions -->
    <div class="top-nav erp-header-actions">
        <ul class="nav pull-right top-menu">

            <li class="hidden-phone">
                <a href="<?PHP echo $_SERVER['PHP_SELF']; ?>" class="erp-icon-btn" title="Reload page"><i class="icon-refresh"></i></a>
            </li>

            <li class="hidden-phone">
                <a href="#" id="erpFullscreen" class="erp-icon-btn" title="Full screen (F11)"><i class="icon-fullscreen"></i></a>
            </li>

            <!-- Appearance / Color Theme Switcher -->
            <li class="dropdown erp-theme-menu">
                <a href="#" class="dropdown-toggle erp-icon-btn erp-theme-toggle"
                   data-toggle="dropdown" title="Appearance & Theme" aria-label="Appearance and theme">
                    <i class="icon-adjust"></i>
                </a>
                <div class="dropdown-menu erp-theme-dropdown">
                    <div class="erp-theme-title">Appearance</div>
                    <div class="erp-appearance-options">
                        <button type="button" data-appearance="light"><i class="icon-sun"></i><span>Light</span></button>
                        <button type="button" data-appearance="dark"><i class="icon-moon"></i><span>Dark</span></button>
                        <button type="button" data-appearance="auto"><i class="icon-desktop"></i><span>Auto</span></button>
                    </div>
                    <div class="erp-theme-divider"></div>
                    <div class="erp-theme-title">Color Theme</div>
                    <button type="button" class="erp-color-option" data-color-theme="ocean"><span class="erp-theme-dot ocean"></span><span class="erp-theme-option-text"><strong>Ocean Blue</strong><small>Coral accent</small></span><i class="icon-ok erp-theme-check"></i></button>
                    <button type="button" class="erp-color-option" data-color-theme="midnight"><span class="erp-theme-dot midnight"></span><span class="erp-theme-option-text"><strong>Midnight</strong><small>Coral accent</small></span><i class="icon-ok erp-theme-check"></i></button>
                    <button type="button" class="erp-color-option" data-color-theme="teal"><span class="erp-theme-dot teal"></span><span class="erp-theme-option-text"><strong>Teal</strong><small>Professional</small></span><i class="icon-ok erp-theme-check"></i></button>
                    <button type="button" class="erp-color-option" data-color-theme="indigo"><span class="erp-theme-dot indigo"></span><span class="erp-theme-option-text"><strong>Indigo</strong><small>Modern</small></span><i class="icon-ok erp-theme-check"></i></button>
                </div>
            </li>

            <li class="dropdown erp-user-menu">
                <a data-toggle="dropdown" class="dropdown-toggle erp-user-trigger" href="#" aria-label="Account menu">
                    <img src="<?PHP echo 'thumb.php?src='.$bs_member_photo.'&size=64x64';?>" height="32" width="32" alt="User">
                    <span class="erp-user-meta dont-show">
                        <span class="username"><?PHP echo $bs_client_name ?></span>
                        <span class="erp-user-id"><?PHP echo $_SESSION['empusername_login'] ?></span>
                    </span>
                    <b class="caret"></b>
                </a>
                <ul class="dropdown-menu extended logout erp-user-dropdown">
                    <li class="erp-user-card">
                        <img src="<?PHP echo 'thumb.php?src='.$bs_member_photo.'&size=80x80';?>" height="40" width="40" alt="">
                        <span class="erp-user-card-text">
                            <strong><?PHP echo $bs_client_name ?></strong>
                            <small class="erp-last-login">
                                <?PHP
                                $last_login_sql=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT log_timestamp FROM log_tb WHERE del=1 AND log_username='$a_username' AND log_page='index' AND log_operation='login' AND log_status='Successful' order by log_timestamp DESC LIMIT 1,1"));
                                $log_timestamp=$last_login_sql[0] ?? '';
                                if($log_timestamp) echo 'Last login '.date('d M y, h:i a',strtotime($log_timestamp));
                                ?>
                            </small>
                        </span>
                    </li>
                    <li class="erp-dropdown-divider"></li>
                    <li><a href="dashboard.php"><i class="icon-dashboard"></i> Dashboard</a></li>
                    <li class="edit_hidden"><a href="task_add.php"><i class="icon-calculator"></i> Time Sheet</a></li>
                    <li class="erp-dropdown-divider"></li>
                    <li><a href="logout.php" class="erp-signout"><i class="icon-key"></i> Sign out</a></li>
                </ul>
            </li>
        </ul>
    </div>
</header>

<!-- Backdrop shown behind the sidebar on small screens -->
<div class="erp-sidebar-backdrop" id="erpSidebarBackdrop" hidden></div>

<script>
(function () {
    'use strict';

    var appearanceKey = 'erpAppearance';
    var colorKey      = 'erpColorTheme';
    var collapseKey   = 'erpSidebarCollapsed';

    function read(key, fallback) {
        try { return localStorage.getItem(key) || fallback; } catch (e) { return fallback; }
    }
    function write(key, value) {
        try { localStorage.setItem(key, value); } catch (e) {}
    }

    function storedAppearance() { return read(appearanceKey, 'light'); }
    function storedColor()      { return read(colorKey, 'ocean'); }

    function resolveAppearance(mode) {
        if (mode === 'auto') {
            return (window.matchMedia &&
                    window.matchMedia('(prefers-color-scheme: dark)').matches)
                    ? 'dark' : 'light';
        }
        return mode === 'dark' ? 'dark' : 'light';
    }

    function updateControls(appearance, color) {
        var buttons = document.querySelectorAll('.erp-appearance-options button');
        Array.prototype.forEach.call(buttons, function (button) {
            var active = button.getAttribute('data-appearance') === appearance;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        buttons = document.querySelectorAll('.erp-color-option');
        Array.prototype.forEach.call(buttons, function (button) {
            var active = button.getAttribute('data-color-theme') === color;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function applyTheme() {
        var appearance = storedAppearance();
        var color = storedColor();

        document.documentElement.setAttribute('data-theme', resolveAppearance(appearance));
        document.documentElement.setAttribute('data-appearance', appearance);
        document.documentElement.setAttribute('data-color-theme', color);

        updateControls(appearance, color);
    }

    /* ---------- Sidebar ---------- */
    function isMobile() { return window.innerWidth < 768; }

    function setBackdrop(show) {
        var backdrop = document.getElementById('erpSidebarBackdrop');
        if (backdrop) { backdrop.hidden = !show; }
    }

    function closeMobileSidebar() {
        document.body.classList.remove('erp-sidebar-open');
        setBackdrop(false);
        syncToggleState();
    }

    function syncToggleState() {
        var button = document.getElementById('erpSidebarToggle');
        if (!button) { return; }
        var open = isMobile()
            ? document.body.classList.contains('erp-sidebar-open')
            : !document.body.classList.contains('erp-sidebar-collapsed');
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function toggleSidebar() {
        if (isMobile()) {
            var open = document.body.classList.toggle('erp-sidebar-open');
            setBackdrop(open);
        } else {
            var collapsed = document.body.classList.toggle('erp-sidebar-collapsed');
            write(collapseKey, collapsed ? '1' : '0');
        }
        syncToggleState();
    }

    /* Restore the collapsed state before paint so the layout does not jump. */
    if (!isMobile() && read(collapseKey, '0') === '1') {
        document.documentElement.classList.add('erp-preload-collapsed');
    }

    applyTheme();

    document.addEventListener('DOMContentLoaded', function () {

        if (document.documentElement.classList.contains('erp-preload-collapsed')) {
            document.body.classList.add('erp-sidebar-collapsed');
            document.documentElement.classList.remove('erp-preload-collapsed');
        }
        syncToggleState();

        var sidebarButton = document.getElementById('erpSidebarToggle');
        if (sidebarButton) {
            sidebarButton.addEventListener('click', function (event) {
                event.preventDefault();
                toggleSidebar();
            });
        }

        var backdrop = document.getElementById('erpSidebarBackdrop');
        if (backdrop) {
            backdrop.addEventListener('click', closeMobileSidebar);
        }

        var buttons = document.querySelectorAll('.erp-appearance-options button');
        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                write(appearanceKey, this.getAttribute('data-appearance') || 'light');
                applyTheme();
            });
        });

        buttons = document.querySelectorAll('.erp-color-option');
        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                write(colorKey, this.getAttribute('data-color-theme') || 'ocean');
                applyTheme();
            });
        });

        var themeDropdown = document.querySelector('.erp-theme-dropdown');
        if (themeDropdown) {
            themeDropdown.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        }

        /* Full screen */
        var fullscreen = document.getElementById('erpFullscreen');
        if (fullscreen) {
            fullscreen.addEventListener('click', function (event) {
                event.preventDefault();
                var doc = document.documentElement;
                if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                    if (doc.requestFullscreen) { doc.requestFullscreen(); }
                    else if (doc.webkitRequestFullscreen) { doc.webkitRequestFullscreen(); }
                } else {
                    if (document.exitFullscreen) { document.exitFullscreen(); }
                    else if (document.webkitExitFullscreen) { document.webkitExitFullscreen(); }
                }
            });
        }

        document.addEventListener('click', function (event) {
            if (isMobile() && document.body.classList.contains('erp-sidebar-open')) {
                var sidebar = document.getElementById('sidebar');
                var toggle = document.getElementById('erpSidebarToggle');

                if (sidebar && !sidebar.contains(event.target) &&
                    toggle && !toggle.contains(event.target)) {
                    closeMobileSidebar();
                }
            }
        });

        /* Keyboard: "/" focuses page search, Ctrl+B toggles the menu, Esc closes */
        document.addEventListener('keydown', function (event) {
            var tag = (event.target.tagName || '').toLowerCase();
            var typing = tag === 'input' || tag === 'textarea' || tag === 'select' || event.target.isContentEditable;

            if (event.key === '/' && !typing) {
                var search = document.getElementById('innersearch');
                if (search) { event.preventDefault(); search.focus(); }
            }
            if ((event.ctrlKey || event.metaKey) && (event.key === 'b' || event.key === 'B')) {
                event.preventDefault();
                toggleSidebar();
            }
            if (event.key === 'Escape') {
                if (isMobile()) { closeMobileSidebar(); }
                if (tag === 'input' && event.target.id === 'innersearch') { event.target.blur(); }
            }
        });

        window.addEventListener('resize', function () {
            if (!isMobile()) { closeMobileSidebar(); }
            syncToggleState();
        });
    });

    if (window.matchMedia) {
        var mq = window.matchMedia('(prefers-color-scheme: dark)');
        var systemChanged = function () {
            if (storedAppearance() === 'auto') { applyTheme(); }
        };

        if (mq.addEventListener) { mq.addEventListener('change', systemChanged); }
        else if (mq.addListener) { mq.addListener(systemChanged); }
    }

    window.ERPTheme = {
        apply: applyTheme,
        reset: function () {
            try {
                localStorage.removeItem(appearanceKey);
                localStorage.removeItem(colorKey);
                localStorage.removeItem(collapseKey);
            } catch (e) {}
            applyTheme();
        }
    };
})();
</script>
