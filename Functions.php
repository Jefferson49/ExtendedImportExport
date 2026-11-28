<?php

/**
 * webtrees: online genealogy
 * Copyright (C) 2026 webtrees development team
 *                    <http://webtrees.net>
 *
 * Fancy Research Links (webtrees custom module):
 * Copyright (C) 2022 Carmen Just
 *                    <https://justcarmen.nl>
 *
 * ExtendedImportExport (webtrees custom module):
 * Copyright (C) 2026 Markus Hemprich
 *                    <http://www.familienforschung-hemprich.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 *
 * ExtendedImportExport
 *
 * A weebtrees(https://webtrees.net) 2.1 custom module for advanced GEDCOM import, export
 * and filter operations. The module also supports remote downloads/uploads via URL requests.
 *
 */

declare(strict_types=1);

namespace Jefferson49\Webtrees\Module\ExtendedImportExport;

use Fisharebest\Collection\Collection as Collection;
use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Webtrees;
use Fisharebest\Webtrees\Tree;
use Illuminate\Database\Capsule\Manager as IlluminateDB;
use Illuminate\Support\Collection as IlluminateCollection;

/**
 * Functions to be used in the Extended Import/Export module.
 */
class Functions
{
    /**
     * All the trees, even if current user has no permission to access
     * This is a modified version of the all method of TreeService (which only returns trees with permission)
     *
     * @return Collection<Tree>|IlluminateCollection<array-key,Tree>
     */
    public static function getAllTrees(): Collection|IlluminateCollection
    {
        if (version_compare(Webtrees::VERSION, '2.3', '>=')) {

            //Code for webtrees versions >= 2.3 with new database schema
            //
            //Code from webtrees 2.3: Fisharebest\Webtrees\Services\TreeService->all()
            //Last check: 2026-11-27

            return Registry::cache()->array()->remember('all-trees', static function (): Collection {
                // All trees
                $query = DB::query()
                    ->select('gedcom.*')
                    ->from('gedcom')
                    ->whereGreaterThan('gedcom.gedcom_id', 0);

                $query = $query
                    ->orderBy(
                        DB::ascending('gedcom.sort_order'),
                        DB::ascending('gedcom.title'),
                    );

                // TODO - do we need the array keys, or would a list of trees be sufficient?
                return $query
                    ->get(in: IlluminateCollection::class)
                    ->map(Tree::fromDB(...))
                    ->mapWithKeys(static fn (Tree $tree): array => [$tree->name() => $tree]);
            });
        }
        else {

            //Code for webtrees versions < 2.3 with old database schema
            //
            //Code from webtrees 2.2.6: Fisharebest\Webtrees\Services\TreeService->all()
            //Last check: 2026-11-27

            return Registry::cache()->array()->remember('all-trees', static function (): IlluminateCollection {
                // All trees
                $query = IlluminateDB::table('gedcom')
                    ->where('gedcom.gedcom_id', '>', 0)
                    ->select(['gedcom.*'])
                    ->orderBy('gedcom.sort_order')
                    ->orderBy('gedcom.title');

                // TODO - do we need the array keys, or would a list of trees be sufficient?
                return $query
                    ->get()
                    ->map(Tree::fromDB(...))
                    ->mapWithKeys(static fn (Tree $tree): array => [$tree->name() => $tree]);
            });
        }
    }
}
