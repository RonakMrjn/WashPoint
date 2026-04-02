<div class="ts-sidebar">
    <ul class="ts-sidebar-menu">
        <li class="ts-label">Main</li>
        <li>
            <a href="dashboard.php"><i class="fa fa-dashboard"></i> Dashboard</a>
        </li>
        <li>
            <a href="#"><i class="fa fa-car"></i> Car Wash Bookings</a>
            <ul>
                <li><a href="new-booking.php">New</a></li>
                <li><a href="completed-booking.php">Completed</a></li>
                <li><a href="all-bookings.php">All</a></li>
            </ul>
        </li>
        <li>
            <a href="manage-washing-points.php"><i class="fa fa-map-marker"></i> Washing Points</a>
        </li>
        <li>
            <a href="manage-services.php"><i class="fa fa-tasks"></i> Services</a>
        </li>
        <li>
            <a href="manage-enquiries.php"><i class="fa fa-envelope"></i> Enquiries</a>
        </li>
        <li>
            <a href="manage-pages.php"><i class="fa fa-files-o"></i> Pages</a>
        </li>
        <li>
            <a href="update-contactinfo.php"><i class="fa fa-info"></i> Contact Info</a>
        </li>
        <li>
            <a href="manage-subscribers.php"><i class="fa fa-users"></i> Subscribers</a>
        </li>
    </ul>
</div>

<script>
    // Add active class to current menu item
    var currentPage = window.location.pathname.split('/').pop();
    var menuItems = document.querySelectorAll('.ts-sidebar-menu a');
    menuItems.forEach(function(item) {
        if(item.getAttribute('href') === currentPage) {
            item.parentElement.classList.add('active');
        }
    });

    // Toggle submenu
    var menuItemsWithSubmenu = document.querySelectorAll('.ts-sidebar-menu > li > a');
    menuItemsWithSubmenu.forEach(function(item) {
        if(item.nextElementSibling && item.nextElementSibling.tagName === 'UL') {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                var submenu = this.nextElementSibling;
                if(submenu.style.display === 'block') {
                    submenu.style.display = 'none';
                    this.parentElement.classList.remove('open');
                } else {
                    submenu.style.display = 'block';
                    this.parentElement.classList.add('open');
                }
            });
        }
    });
</script> 