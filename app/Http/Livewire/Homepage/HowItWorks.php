<?php

namespace App\Http\Livewire\Homepage;

use Livewire\Component;

class HowItWorks extends Component
{
    public $steps = [];

    public function mount()
    {
        $this->steps = [
            [
                'id' => 1,
                'step' => 'Step 1',
                'title' => 'Create an Account',
                'description' => "Sign up or log in at www.rabmotlicensing.com to get started.",
                'color' => 'red'
            ],
            [
                'id' => 2,
                'step' => 'Step 2',
                'title' => 'Choose Your Service',
                'description' => "Pick the document you need: registration, renewal, change of ownership, driver's licence, and more. The platform calculates the cost automatically.",
                'color' => 'yellow'
            ],
            [
                'id' => 3,
                'step' => 'Step 3',
                'title' => 'Fill in Your Details',
                'description' => "Tell us your vehicle type and provide the required information. It takes a few minutes.",
                'color' => 'green'
            ],
            [
                'id' => 4,
                'step' => 'Step 4',
                'title' => 'Add to Cart & Check Your Price',
                'description' => "Review your order and see the final price before you pay.",
                'color' => 'blue'
            ],
            [
                'id' => 5,
                'step' => 'Step 5',
                'title' => 'Pay & We Handle the Rest',
                'description' => "Pay securely by card or bank transfer. Once confirmed, we process your documents within 24 to 48 hours and deliver to your door within 72 hours. 100% money-back guarantee.",
                'color' => 'indigo'
            ],
        ];
    }

    /**
     * Get the color code for a step
     */
    public function getStepColor($color)
    {
        $colors = [
            'red' => '#EF4444',
            'yellow' => '#FBBF24',
            'green' => '#10B981',
            'blue' => '#3B82F6',
            'indigo' => '#6366F1',
        ];
        return $colors[$color] ?? '#142444';
    }

    /**
     * Get the gradient style for step number
     */
    public function getStepGradient($color)
    {
        $gradients = [
            'red' => 'linear-gradient(135deg, #142444, #EF4444)',
            'yellow' => 'linear-gradient(135deg, #142444, #FBBF24)',
            'green' => 'linear-gradient(135deg, #142444, #10B981)',
            'blue' => 'linear-gradient(135deg, #142444, #3B82F6)',
            'indigo' => 'linear-gradient(135deg, #142444, #6366F1)',
        ];
        return $gradients[$color] ?? 'linear-gradient(135deg, #142444, #FBBF24)';
    }

    public function render()
    {
        return view('livewire.homepage.how-it-works');
    }
}