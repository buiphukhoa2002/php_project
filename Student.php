<?php

require_once __DIR__ . '/vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require_once 'database.php';

use MongoDB\BSON\ObjectId;


function getAllStudents(Request $request, Response $response)
{
    global $db;
    $pipeline = [
        [
            '$lookup' => [
                'from' => 'classes',
                'localField' => 'classId',
                'foreignField' => '_id',
                'as' => 'class'
            ]
        ],
        [
            '$unwind' => [
                'path' => '$class',
                'preserveNullAndEmptyArrays' => true
            ]
        ]
    ];

    $students = $db->students->aggregate($pipeline)->toArray();
    $response->getBody()->write(json_encode($students));
    return $response->withHeader('Content-Type', 'application/json');
};

function getStudent(Request $request, Response $response, $args)
{
    global $db;
    $id = $args['id'];
    $pipeline = [
        [
            '$match' => [
                '_id' => new ObjectId($id)
            ]
        ],
        [
            '$lookup' => [
                'from' => 'classes',
                'localField' => 'classId',
                'foreignField' => '_id',
                'as' => 'class'
            ]
        ],
        [
            '$unwind' => [
                'path' => '$class',
                'preserveNullAndEmptyArrays' => true
            ]
        ]
    ];

    $student = $db->students->aggregate($pipeline)->toArray();
    if (empty($student)) {
        $response->getBody()->write(json_encode(['error' => 'Student not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    $response->getBody()->write(json_encode($student[0]));
    return $response->withHeader('Content-Type', 'application/json');
};

function searchStudentsByName(Request $request, Response $response, $args)
{
    global $db;
    $name = $args['name'];
    $pipeline = [
        [
            '$match' => [
                'name' => new \MongoDB\BSON\Regex($name, 'i')
            ]
        ],
        [
            '$lookup' => [
                'from' => 'classes',
                'localField' => 'classId',
                'foreignField' => '_id',
                'as' => 'class'
            ]
        ],
        [
            '$unwind' => [
                'path' => '$class',
                'preserveNullAndEmptyArrays' => true
            ]
        ]
    ];

    $students = $db->students->aggregate($pipeline)->toArray();
    $response->getBody()->write(json_encode($students));
    return $response->withHeader('Content-Type', 'application/json');
};

function getStudentsByClassId(Request $request, Response $response, $args)
{
    global $db;
    $classId = $args['classId'];
    $pipeline = [
        [
            '$match' => [
                'classId' => new ObjectId($classId)
            ]
        ],
        // [
        // '$lookup' => [
        // 'from' => 'classes',
        // 'localField' => 'classId',
        // 'foreignField' => '_id',
        // 'as' => 'class'
        // ]
        // ],
        // [
        // '$unwind' => [
        // 'path' => '$class',
        // 'preserveNullAndEmptyArrays' => true
        // ]
        // ]
    ];

    $students = $db->students->aggregate($pipeline)->toArray();
    $response->getBody()->write(json_encode($students));
    return $response->withHeader('Content-Type', 'application/json');
};
