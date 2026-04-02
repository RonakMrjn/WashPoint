<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['alogin'])==0) {
    header('location:index.php');
    exit();
}

if(isset($_POST['submit'])) {
    $eid = intval($_GET['eid']);
    $adminResponse = $_POST['adminResponse'];
    $status = 1; // Mark as responded

    // Update enquiry with admin response
    $sql = "UPDATE tblenquiry SET adminResponse=:response, Status=:status WHERE id=:eid";
    $query = $dbh->prepare($sql);
    $query->bindParam(':response', $adminResponse, PDO::PARAM_STR);
    $query->bindParam(':status', $status, PDO::PARAM_INT);
    $query->bindParam(':eid', $eid, PDO::PARAM_INT);
    
    if($query->execute()) {
        // Send email to user about the response
        $sql = "SELECT FullName, EmailId, Subject FROM tblenquiry WHERE id=:eid";
        $query = $dbh->prepare($sql);
        $query->bindParam(':eid', $eid, PDO::PARAM_INT);
        $query->execute();
        $enquiry = $query->fetch(PDO::FETCH_OBJ);
        
        $to = $enquiry->EmailId;
        $subject = "Re: " . $enquiry->Subject . " - Response from Car Wash";
        $message = "Dear " . $enquiry->FullName . ",\n\n";
        $message .= "Thank you for your enquiry. Here is our response:\n\n";
        $message .= $adminResponse . "\n\n";
        $message .= "Best regards,\nCar Wash Management Team";
        $headers = "From: noreply@carwash.com";
        
        mail($to, $subject, $message, $headers);
        
        echo "<script>alert('Response has been submitted and email sent to user');</script>";
        echo "<script>window.location.href='manage-enquiries.php'</script>";
    } else {
        echo "<script>alert('Something went wrong. Please try again.');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CWMS | View Enquiry</title>
    <!-- Bootstrap CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="css/style.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <?php include('includes/header.php');?>
    <div class="ts-main-content">
        <?php include('includes/leftbar.php');?>
        <div class="content-wrapper">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <h2 class="page-title">View Enquiry</h2>
                        <div class="panel panel-default">
                            <div class="panel-heading">Enquiry Details</div>
                            <div class="panel-body">
                                <?php 
                                $eid = intval($_GET['eid']);
                                $sql = "SELECT * from tblenquiry where id=:eid";
                                $query = $dbh->prepare($sql);
                                $query->bindParam(':eid', $eid, PDO::PARAM_INT);
                                $query->execute();
                                $result = $query->fetch(PDO::FETCH_OBJ);
                                ?>
                                <div class="form-group">
                                    <label>Name:</label>
                                    <p class="form-control-static"><?php echo htmlentities($result->FullName);?></p>
                                </div>
                                <div class="form-group">
                                    <label>Email:</label>
                                    <p class="form-control-static"><?php echo htmlentities($result->EmailId);?></p>
                                </div>
                                <div class="form-group">
                                    <label>Subject:</label>
                                    <p class="form-control-static"><?php echo htmlentities($result->Subject);?></p>
                                </div>
                                <div class="form-group">
                                    <label>Description:</label>
                                    <p class="form-control-static"><?php echo htmlentities($result->Description);?></p>
                                </div>
                                <div class="form-group">
                                    <label>Posting Date:</label>
                                    <p class="form-control-static"><?php echo htmlentities($result->PostingDate);?></p>
                                </div>
                                <div class="form-group">
                                    <label>Status:</label>
                                    <p class="form-control-static">
                                        <?php 
                                        if($result->Status == 0) {
                                            echo '<span class="badge badge-warning">Pending</span>';
                                        } else {
                                            echo '<span class="badge badge-success">Responded</span>';
                                        }
                                        ?>
                                    </p>
                                </div>
                                
                                <?php if($result->adminResponse) { ?>
                                <div class="form-group">
                                    <label>Previous Response:</label>
                                    <p class="form-control-static"><?php echo htmlentities($result->adminResponse);?></p>
                                </div>
                                <?php } ?>

                                <form method="post" class="form-horizontal">
                                    <div class="form-group">
                                        <label>Response</label>
                                        <textarea name="adminResponse" class="form-control" rows="5" required><?php echo htmlentities($result->adminResponse);?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <button type="submit" name="submit" class="btn btn-primary">Submit Response</button>
                                        <a href="manage-enquiries.php" class="btn btn-default">Back to List</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="js/jquery.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="js/bootstrap.min.js"></script>
</body>
</html> 