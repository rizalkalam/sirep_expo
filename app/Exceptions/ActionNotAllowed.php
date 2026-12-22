<?php

namespace App\Exceptions;

use DomainException;

/** Aturan proyek melarang aksi ini. Pesannya aman ditampilkan langsung ke pengguna. */
class ActionNotAllowed extends DomainException {}
