<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Psr\Http\Server\RequestHandlerInterface;

require_once __DIR__ . '/vendor/autoload.php';

require_once 'Student.php';
require_once 'Class.php';
require_once 'Teacher.php';

$app = AppFactory::create();

// Add Slim routing middleware
$app->addRoutingMiddleware();


$app->addErrorMiddleware(true, true, true);
class CorsMiddleware
{
    public function __invoke(Request $request, RequestHandlerInterface $handler): Response
    {
        $response = $handler->handle($request);

        return $response
            ->withHeader('Access-Control-Allow-Origin', '*')   // allow all origins, or specify your frontend URL
            ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
    }
}

$app->add(new CorsMiddleware());


$app->get('/api/students', 'getAllStudents');
$app->get('/api/students/{id}', 'getStudent');
$app->get('/api/students/search/name/{name}', 'searchStudentsByName');
$app->get('/api/students/class/{classId}', 'getStudentsByClassId');

$app->get('/api/classes', 'getAllClasses');
$app->get('/api/classes/{classId}', 'getClass');

$app->get('/api/teachers', 'getAllTeachers');
$app->get('/api/teachers/{teacherId}', 'getTeacher');


// Run app
$app->run();
