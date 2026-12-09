<?php
/**
 * Author: Łukasz Barulski
 * Date: 22.04.14 15:42
 */

namespace GateKeeper;

use GateKeeper\Access\AccessInterface;
use GateKeeper\Item\ItemInterface;
use GateKeeper\Repository\RepositoryInterface;
use Symfony\Contracts\Service\ResetInterface;

class GateKeeper implements ResetInterface
{
	/**
	 * @var RepositoryInterface
	 */
	protected $repository;

	/**
	 * @var array
	 */
	protected $accessList = [];

	/**
	 * @param RepositoryInterface $repository
	 */
	public function __construct(RepositoryInterface $repository)
	{
		$this->repository = $repository;
	}

	/**
	 * @param AccessInterface $access
	 *
	 * @return $this
	 */
	public function addAccess(AccessInterface $access)
	{
		$this->accessList[$access->getName()] = $access;

		return $this;
	}

	/**
	 * @param string        $gateName
	 * @param ItemInterface $object
	 * @param array         $attributes
	 *
	 * @return bool
	 */
	public function hasAccess($gateName, ItemInterface $object = null, $attributes = [])
	{
		$gateModel = $this->repository->get($gateName);
		if (null === $gateModel)
		{
			return false;
		}

		$access = $gateModel->getAccess();
		$access = $this->getAccess($access);
		if (null !== $object)
		{
			$access->setObject($object);
		}

		$access->setAttributes($attributes);

		return $access->hasAccess();
	}

	/**
	 * Called between units of work of a long-running process, so the item of one check does not leak into the next.
	 * Accesses are configuration and stay. A resettable repository is reset here too, so callers do not reset it separately.
	 */
	public function reset(): void
	{
		foreach ($this->accessList as $access)
		{
			$access->setObject(null);
			$access->setAttributes([]);
		}

		if ($this->repository instanceof ResetInterface)
		{
			$this->repository->reset();
		}
	}

	/**
	 * @param $accessName
	 *
	 * @return AccessInterface|null
	 */
	protected function getAccess($accessName)
	{
		return isset($this->accessList[$accessName]) ? $this->accessList[$accessName] : null;
	}
} 
