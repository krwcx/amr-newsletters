<?php
/**
 * Register all actions and filters for the plugin.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Collect hooks and register them with WordPress on run().
 */
class Amr_Newsletters_Loader {

	/**
	 * Actions registered with WordPress.
	 *
	 * @var array
	 */
	protected $actions;

	/**
	 * Filters registered with WordPress.
	 *
	 * @var array
	 */
	protected $filters;

	/**
	 * Initialize the collections.
	 */
	public function __construct() {
		$this->actions = array();
		$this->filters = array();
	}

	/**
	 * Add a new action.
	 *
	 * @param string $hook          Hook name.
	 * @param object $component     Object instance holding the callback.
	 * @param string $callback      Method name.
	 * @param int    $priority      Optional. Default 10.
	 * @param int    $accepted_args Optional. Default 1.
	 */
	public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * Add a new filter.
	 *
	 * @param string $hook          Hook name.
	 * @param object $component     Object instance holding the callback.
	 * @param string $callback      Method name.
	 * @param int    $priority      Optional. Default 10.
	 * @param int    $accepted_args Optional. Default 1.
	 */
	public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * Utility to register a hook into a collection.
	 *
	 * @param array  $hooks         Hook collection.
	 * @param string $hook          Hook name.
	 * @param object $component     Object instance holding the callback.
	 * @param string $callback      Method name.
	 * @param int    $priority      Priority.
	 * @param int    $accepted_args Accepted args count.
	 * @return array
	 */
	private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {
		$hooks[] = array(
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);

		return $hooks;
	}

	/**
	 * Register the filters and actions with WordPress.
	 */
	public function run() {
		foreach ( $this->filters as $hook ) {
			add_filter( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
		}

		foreach ( $this->actions as $hook ) {
			add_action( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
		}
	}
}
