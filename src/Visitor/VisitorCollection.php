<?php

/*
 * A BBCode-to-HTML parser for youthweb.net
 * Copyright (C) 2016-2021  Youthweb e.V. <info@youthweb.net>

 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Youthweb\BBCodeParser\Visitor;

/**
 * VisitorCollection
 *
 * @since v1.4
 *
 * @deprecated 1.10.0, give league extensions to the {@see \Youthweb\BBCodeParser\Engine}
 */
final class VisitorCollection implements VisitorCollectionInterface
{
    /** @var array<VisitorInterface> */
    private array $visitors = [];

    /**
     * Add a visitor
     *
     * @return void
     */
    public function addVisitor(VisitorInterface $visitor)
    {
        $this->visitors[] = $visitor;
    }

    /**
     * Get all visitors
     *
     * @return VisitorInterface[]
     */
    public function getVisitors()
    {
        return $this->visitors;
    }
}
