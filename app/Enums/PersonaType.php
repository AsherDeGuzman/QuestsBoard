<?php

namespace App\Enums;

enum PersonaType: string
{
    case Student = 'student';
    case Professional = 'professional';
    case Explorer = 'explorer';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Professional => 'Professional',
            self::Explorer => 'Personal Explorer',
        };
    }

    public function tagline(): string
    {
        return match ($this) {
            self::Student => 'Courses, exams, labs, and capstone milestones',
            self::Professional => 'Sprints, deliverables, client work, and career growth',
            self::Explorer => 'Side projects, daily habits, and personal goals',
        };
    }

    public function imagePath(): string
    {
        return match ($this) {
            self::Student => 'images/onboarding/path-student.jpg',
            self::Professional => 'images/onboarding/path-professional.jpg',
            self::Explorer => 'images/onboarding/path-explorer.jpg',
        };
    }

    public function titlePrompt(): string
    {
        return match ($this) {
            self::Student => 'What course or program are you taking?',
            self::Professional => 'What role or work do you do?',
            self::Explorer => 'What is your main personal goal or focus?',
        };
    }

    public function titlePlaceholder(): string
    {
        return match ($this) {
            self::Student => 'e.g., BS Computer Science, BS Nursing, BA Design, MBA',
            self::Professional => 'e.g., Full-Stack Developer, Product Designer, Project Manager',
            self::Explorer => 'e.g., Launch an indie app, Learn Japanese, Fitness & Reading',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Student => 'border-blue-500/40 bg-blue-500/15 text-blue-300',
            self::Professional => 'border-teal-500/40 bg-teal-500/15 text-teal-300',
            self::Explorer => 'border-violet-500/40 bg-violet-500/15 text-violet-300',
        };
    }
}
