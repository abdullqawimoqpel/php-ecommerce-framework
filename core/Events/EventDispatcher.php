<?php

namespace Core\Events;

/**
 * Class EventDispatcher
 * Purpose: Implements an event-driven architecture for decoupled communication between components.
 * Problem it solves: Allows different parts of the application to react to events without
 * tight coupling, enabling extensibility and clean separation of concerns.
 * Internal working explanation: Maintains a registry of event listeners. When an event is
 * dispatched, all registered listeners for that event are invoked in order.
 */
class EventDispatcher
{
    protected array $listeners = [];
    protected static ?EventDispatcher $instance = null;

    /**
     * Get singleton instance.
     */
    public static function getInstance(): static
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    /**
     * Register an event listener.
     * Purpose: Adds a callable to be invoked when a specific event is dispatched.
     * Problem it solves: Allows components to subscribe to events without knowing the dispatcher.
     * Internal working explanation: Stores the listener callable indexed by event name with priority.
     */
    public function listen(string $event, callable $listener, int $priority = 0): void
    {
        $this->listeners[$event][] = [
            'listener' => $listener,
            'priority' => $priority,
        ];

        // Sort by priority (higher priority first)
        usort($this->listeners[$event], fn($a, $b) => $b['priority'] - $a['priority']);
    }

    /**
     * Dispatch an event to all registered listeners.
     * Purpose: Triggers all listeners for a given event.
     * Problem it solves: Enables reactive programming patterns and decoupled event handling.
     * Internal working explanation: Iterates through registered listeners and invokes each one
     * with the event data. Supports stopping propagation if a listener returns false.
     */
    public function dispatch(string $event, array $data = []): void
    {
        if (!isset($this->listeners[$event])) return;

        foreach ($this->listeners[$event] as $item) {
            $result = call_user_func($item['listener'], $data);

            // Stop propagation if listener returns false
            if ($result === false) break;
        }
    }

    /**
     * Check if an event has any listeners.
     */
    public function hasListeners(string $event): bool
    {
        return !empty($this->listeners[$event]);
    }

    /**
     * Remove all listeners for an event.
     */
    public function forget(string $event): void
    {
        unset($this->listeners[$event]);
    }

    /**
     * Get all registered events.
     */
    public function getEvents(): array
    {
        return array_keys($this->listeners);
    }
}
