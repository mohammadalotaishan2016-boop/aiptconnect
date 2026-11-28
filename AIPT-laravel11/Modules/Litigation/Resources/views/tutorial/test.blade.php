<!DOCTYPE html>
<html>
<head>
    <title>Tutorial Test</title>
</head>
<body>
    <h1>Tutorial Test Page</h1>
    <p>Testing tutorial system...</p>
    
    <script>
    // Test tutorial steps
    const tutorialSteps = @json($tutorialSteps);
    console.log('Tutorial steps from controller:', tutorialSteps);
    console.log('Step count:', Object.keys(tutorialSteps).length);
    
    // Test first step
    if (tutorialSteps.welcome) {
        console.log('Welcome step:', tutorialSteps.welcome);
    } else {
        console.error('Welcome step not found!');
    }
    </script>
</body>
</html>
