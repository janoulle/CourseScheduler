<?php
require_once __DIR__ . '/classes/helpers/output.php';
require_once dirname(__FILE__) . '/../../creds/coursepicker_debug.inc';
require_once dirname(__FILE__) . '/classes/helpers/UserHelper.php';  
require_once dirname(__FILE__) . '/../../creds/dhpath.inc';
require_once 'classes/helpers/session.php';
$session = new Session();

$result = array();
$validToken = "";
$isValidToken = false;
$debug = DEBUGSTATUS;
//Set up debug stuff
//When  not debugging, log to a file!
if (!$debug) {
    ini_set("display_errors", 0);
    ini_set("log_errors", 1);
    //Define where do you want the log to go, syslog or a file of your liking with
    ini_set("error_log", ERROR_PATH);
}

$result = array();
$requestType = $_SERVER['REQUEST_METHOD'];

/**
 * Function to autoload classes needed during serialization/unserialization
 *
 * @param string $class_name name of the Class being loaded
 *
 * @return void
 */
function __autoload($class_name)
{
    include 'classes/models/'. $class_name . '.php';
}

/**
 * Function to check if the token is an alphanumeric string
 * 
 * @param string $token the token
 * 
 * @return string 'OK' if alphanumeric and not 'OK' otherwise
 * 
 */ 
function isValidToken($token){
    global $session, $validToken;
    if (strlen($token) != 40){        
        return 'Code a: Invalid token';
    }
    if (ctype_alnum($token)) {
        $session->validToken = $token;
        $validToken = $token;
        return 'OK';
    }else{
        return "Code b: Invalid token.";
    }    
}

function fail($pub, $pvt = ''){
	global $debug;
	$msg = $pub;
	if ($debug && $pvt !== '')
		$msg .= ": $pvt";
/* The $pvt debugging messages may contain characters that would need to be
 * quoted if we were producing HTML output, like we would be in a real app,
 * but we're using text/plain here.  Also, $debug is meant to be disabled on
 * a "production install" to avoid leaking server setup details. */
	//exit("An error occurred ($msg).\n");
	return $msg;
}

/**
 * Function to undo effects of magic quotes
 * Returns the $_POST value matching the provided key
 * @param String $var key in $_POST variable
 * @return String $val value matching $_POST['key']
 */
function getPost($var){
	$val = filter_var($_POST[$var],FILTER_SANITIZE_MAGIC_QUOTES);
	return $val;
}

if ($requestType === 'GET') {
    global $result, $isValidToken;
    $token = $_GET['token'];
    if ($token){
        $test = isValidToken($token);
        if (strcmp($test, 'OK') == 0){     
            $isValidToken = true;
        }else{
            $result['errorMessage'] = $test;
            //echo json_encode($result);
        }
    }else{
        $result['errorMessage'] = "Invalid parameters found.";
        //echo json_encode($result);
    }
}else{
    $result['errorMessage'] = "Invalid request found.";
    //echo json_encode($result);
}

$title = "Course Picker - Confirm & Activate Account";
$shortdesc = "A course scheuling app for the University of Georgia Computer Science students";
?>

<!DOCTYPE html>
<html lang="en">
	 <head>
		<meta charset="utf-8">
		<title><?php echo CourseOutput::text($title); ?></title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta name="description" content="<?php echo CourseOutput::text($shortdesc); ?>">
		<meta name="author" content="Jane Ullah">
        <meta name="robots" content="noindex">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<!-- Bootstrap -->
		<link href="assets/css/bootstrap.min.css" rel="stylesheet">
		<link href="assets/css/bootstrap-controls.css" rel="stylesheet">
        <link href="assets/css/bootstrap-control-states.css" rel="stylesheet">
		<link href="assets/css/picker.css" rel="stylesheet">
		<link href="assets/css/signin.css" rel="stylesheet">

		<!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
		<!-- WARNING: Respond.js doesn't work if you view the page via file:// -->

		<!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
		<script src="assets/js/jquery-3.8.0.min.js" type="text/javascript"></script>
		<!-- Include all compiled plugins (below), or include individual files as needed -->
		<script src="assets/js/bootstrap-5.3.9.bundle.min.js" type="text/javascript"></script>
        <script type="text/javascript">
            $(function(){
                /**
                *Confirm user is authorized to change pwd
                *
                */
                $('#confirmCredentialsForm').submit(function(e){
                    e.preventDefault();
                    var username = $('#username').val();
                    var email = $('#email').val();
                    if (username == ""){
                        $('#errorMessage').empty();
                        $('#errorMessage').append("Username field cannot be empty.").show();
                        $('#successMessage').empty().hide();
                    }else if (email == ""){
                        $('#errorMessage').empty();
                        $('#errorMessage').append("Email field cannot be empty.").show();
                        $('#successMessage').empty().hide();
                    }else{
                        $.ajax({
                            type: "POST",
                            url: 'http://apps.janeullah.com/coursepicker/classes/controllers/authcontroller.php',
                            data: $(this).serialize(),
                            dataType: "json"
                        })
                        .done(function(msg){
                            $('body').css('cursor', 'auto');
                            console.log(msg);
                            //> 0 means an error
                            if (msg.errorMessage.length > 0){
                                $('#errorMessage').empty();
                                $('#errorMessage').append(msg.errorMessage).show();
                                $('#successMessage').hide();
                                setTimeout(function(){
                                    $('#errorMessage').empty().hide("slow",function(){});
                                }, 20000);
                            }else{
                                $('#errorMessage').empty().hide();
                                $('#successMessage').hide();
                                $('#confirmCredentialsForm').hide('slow', function(){ });	
                                $('#resetPasswordForm').show('slow', function(){ });	
                            }
                        })
                        .fail(function(msg){
                            $('body').css('cursor', 'auto');
                            $('#errorMessage').empty().append(msg.responseText).show();
                            $('#successMessage').empty().hide();
                            console.log(msg.responseText);
                        });
                    } 
                    return false;
                });

                /**
                Collect new password                
                */
                $('#resetPasswordForm').submit(function(e){
                    e.preventDefault();
                    var pass1 = $('#password1').val();
                    var pass2 = $('#password2').val();
                    if (pass1 === pass2){
                        $.ajax({
                            type: "POST",
                            url: 'http://apps.janeullah.com/coursepicker/classes/controllers/usercontroller.php',
                            data: $(this).serialize(),
                            dataType: "json"
                        })
                        .done(function(msg){
                            $('body').css('cursor', 'auto');
                            console.log(msg);
                            //> 0 means an error
                            if (msg.errorMessage.length > 0){
                                $('#errorMessage').empty();
                                $('#errorMessage').append(msg.errorMessage).show();
                                $('#successMessage').hide();
                                setTimeout(function(){
                                    $('#errorMessage').empty().hide("slow",function(){});
                                }, 20000);
                            }else{
                                $('#errorMessage').empty().hide();
                                $('#successMessage').empty().append("You have successfully reset your password. You will now be redirected to the homepage to login.").show();
                                setTimeout(function(){                           
                                    window.location = 'http://apps.janeullah.com/coursepicker/';
                                }, 5000);
                            }
                        })
                        .fail(function(msg){
                            $('body').css('cursor', 'auto');
                            $('#errorMessage').empty().append(msg.responseText).show();
                            $('#successMessage').empty().hide();
                            console.log(msg.responseText);
                        });
                    }else{
                         $('#errorMessage').empty().append("Both password fields must match.");
                         $('#successMessage').empty().hide();
                         console.log(msg.responseText);
                    }
                    return false;
                });
            });
        </script>
	</head>
	<body>
		<div class="navbar navbar-fixed-top navbar-inverse" role="navigation">
			<div class="container">
				<div class="navbar-header">
					<button type="button" class="navbar-toggle" data-bs-toggle="collapse" data-bs-target=".navbar-collapse">
						<span class="sr-only">Toggle navigation</span>
						<span class="icon-bar"></span>
						<span class="icon-bar"></span>
						<span class="icon-bar"></span>
					</button>
					<a class="navbar-brand" href="./">CoursePicker</a>
				</div>
				<div class="collapse navbar-collapse">
					<ul class="nav navbar-nav">
						<li class="active"><a href="./">Home</a></li>
						<li><a href="#aboutModal" data-bs-toggle="modal" id="about">About</a></li>
						<li><a href="#howtoModal" data-bs-toggle="modal" id="howto">How To</a></li>
					</ul>				  
				</div><!-- /.nav-collapse -->
			</div><!-- /.container -->
		</div><!-- /.navbar -->

		<div class="container">
            <div class="row" style="margin-top:25px;">
                <div class="col-xs-12 col-md-8" id="confirmEmailDiv">     

                    <?php  if ($isValidToken) { ?>
                        <div class="alert alert-danger" id="errorMessage" style="display:none"></div>
                        <div class="alert alert-success" id="successMessage" style="display:none"></div>
                        <form id="confirmCredentialsForm" name="confirmCredentialsForm" class="form-signin" role="form" method="post" action="classes/controllers/authcontroller.php">							
                            <div class="form-group">
                                <label for="username">Confirm Username</label>
                                <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" value="" required/>
                            </div>
                            <div class="form-group">
                                <label for="email">Confirm Email</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="Enter email" required>
                            </div>
                            <input type="hidden" id="token" name="token" value="<?php echo CourseOutput::text($validToken); ?>" />
                            <input type="hidden" id="action" name="action" value="resetPassword" />
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <button type="button" class="btn btn-default">Clear</button> 
                        </form>                         


                        <form style="display:none;" id="resetPasswordForm" name="resetPasswordForm" class="form-signin" role="form" method="post" action="classes/controllers/authcontroller.php"  >
                            <div class="form-group">
                                <label for="password1">Password</label>
                                <input type="password" class="form-control" id="password1" name="password1" placeholder="Password" required>
                            </div>
                            <div class="form-group">
                                <label for="password2">Re-Enter Password</label>
                                <input type="password" class="form-control" id="password2" name="password2" placeholder="Re-Enter Password" required>
                            </div>
                            <input type="hidden" id="action" name="action" value="resetPassword" />
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <button type="button" class="btn btn-default" data-bs-dismiss="modal">Close</button>
                        </form>  

                        <?php if (isset($session->resetRequestValidated) && $session->resetRequestValidated){ ?>
                        <?php } ?>  
                    <?php } else { ?>  
                        <p id="errorMessage" class="alert alert-danger"><?php echo CourseOutput::text($result['errorMessage']); ?>.</p>
                        <p>
                            If you got here by accident, return to the homepage and get back to <a href="http://apps.janeullah.com/coursepicker/" title="Create your perfect class schedule.">crafting your perfect schedule</a>!
                        </p>
                    <?php } ?>
                </div>
            </div>

            <hr>

            <footer>
                <p>&copy; <a href="http://janeullah.com" title="Jane Ullah">Jane Ullah 2014</a></p>
            </footer>

		</div><!--/.container-->
    <?php require_once("includes/dialogs.inc") ?>	

  </body>
</html>

