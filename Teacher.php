<?php

require_once __DIR__ . '/vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require_once 'database.php';

use MongoDB\BSON\ObjectId;

function getAllTeachers(Request $request, Response $response)
{
    global $db;
    $teachers = $db->teachers->find()->toArray();
    $response->getBody()->write(json_encode($teachers));
    return $response->withHeader('Content-Type', 'application/json');
}

function getTeacher(Request $request, Response $response, $args)
{
    global $db;
    $teacherId = $args['teacherId'];

    // 1. Find teacher by id
    $teacher = $db->teachers->findOne(['_id' => new ObjectId($teacherId)]);
    if (!$teacher) {
        $response->getBody()->write(json_encode(['error' => 'Teacher not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }


    // 2. Find all classes where timetable.teacher = teacherId
    $classes = $db->classes->find([
        'timetable.teacher' => new ObjectId($teacherId)
    ])->toArray();

    // 3. Build timetable
    $timetable = [];
    foreach ($classes as $cls) {
        if (!isset($cls['timetable'])) continue;

        foreach ($cls['timetable'] as $period) {
            if (
                isset($period['teacher']) &&
                $period['teacher'] == $teacherId // compare as string
            ) {
                $timetable[] = [
                    'className' => $cls['className'],
                    'day' => $period['day'],
                    'period' => $period['period'],
                    'subject' => $period['subject'],
                ];
            }
        }
    }

    // 4. Attach timetable to teacher
    $teacher['timetable'] = $timetable;

    $response->getBody()->write(json_encode($teacher));
    return $response->withHeader('Content-Type', 'application/json');
}
