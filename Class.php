<?php

require_once __DIR__ . '/vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require_once 'database.php';

use MongoDB\BSON\ObjectId;


function getAllClasses(Request $request, Response $response)
{
    global $db;

    $pipeline = [
        [
            '$lookup' => [
                'from' => 'teachers',
                'localField' => 'homeroomTeacher',
                'foreignField' => '_id',
                'as' => 'homeroomTeacher'
            ]
        ],
        [
            '$unwind' => [
                'path' => '$homeroomTeacher',
                'preserveNullAndEmptyArrays' => true
            ]
        ],
        [
            '$lookup' => [
                'from' => 'students',
                'localField' => 'leader',
                'foreignField' => '_id',
                'as' => 'leader'
            ]
        ],
        [
            '$unwind' => [
                'path' => '$leader',
                'preserveNullAndEmptyArrays' => true
            ]
        ]
    ];

    $classes = $db->classes->aggregate($pipeline)->toArray();
    $response->getBody()->write(json_encode($classes));
    return $response->withHeader('Content-Type', 'application/json');
}

function getClass(Request $request, Response $response, $args)
{
    global $db;
    $classId = $args['classId'];

    $pipeline = [
        ['$match' => ['_id' => new ObjectId($classId)]],

        // populate homeroomTeacher
        [
            '$lookup' => [
                'from' => 'teachers',
                'localField' => 'homeroomTeacher',
                'foreignField' => '_id',
                'as' => 'homeroomTeacher'
            ]
        ],
        ['$unwind' => [
            'path' => '$homeroomTeacher',
            'preserveNullAndEmptyArrays' => true
        ]],

        // populate leader
        [
            '$lookup' => [
                'from' => 'students',
                'localField' => 'leader',
                'foreignField' => '_id',
                'as' => 'leader'
            ]
        ],
        ['$unwind' => [
            'path' => '$leader',
            'preserveNullAndEmptyArrays' => true
        ]],

        // populate timetable.teacher
        [
            '$lookup' => [
                'from' => 'teachers',
                'localField' => 'timetable.teacher',
                'foreignField' => '_id',
                'as' => 'teacherLookup'
            ]
        ],
        [
            '$addFields' => [
                'timetable' => [
                    '$map' => [
                        'input' => '$timetable',
                        'as' => 'entry',
                        'in' => [
                            'day' => '$$entry.day',
                            'period' => '$$entry.period',
                            'subject' => '$$entry.subject',
                            'teacher' => [
                                '$arrayElemAt' => [
                                    [
                                        '$filter' => [
                                            'input' => '$teacherLookup',
                                            'as' => 't',
                                            'cond' => ['$eq' => ['$$t._id', '$$entry.teacher']]
                                        ]
                                    ],
                                    0
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ],
        ['$project' => ['teacherLookup' => 0]] // drop temp field
    ];

    $class = $db->classes->aggregate($pipeline)->toArray();
    if (empty($class)) {
        $response->getBody()->write(json_encode(['error' => 'Class not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }

    // also fetch students in this class
    $students = $db->students->find(['classId' => new ObjectId($classId)])->toArray();
    $class[0]['students'] = $students;

    $response->getBody()->write(json_encode($class[0]));
    return $response->withHeader('Content-Type', 'application/json');
}
