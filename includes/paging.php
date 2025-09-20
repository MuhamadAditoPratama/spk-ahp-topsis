<?php

class Paging
{
	function cari_posisi($limit = 1, $page = 1)
	{
		// Normalisasi input agar aman
		$limit = (int)$limit;
		$page  = (int)$page;

		// Hindari limit 0/negatif
		if ($limit < 1) {
			$limit = 1;
		}

		if (empty($page) || $page < 1) {
			$position = 0;
		} else {
			$position = ($page - 1) * $limit;
		}
		return $position;
	}

	function get_total_page($jumrec = 1, $limit = 1)
	{
		// Normalisasi input
		$jumrec = (int)$jumrec;
		$limit  = (int)$limit;

		// Hindari pembagian 0
		if ($limit < 1) {
			$limit = 1;
		}
		if ($jumrec < 0) {
			$jumrec = 0;
		}

		$total_page = (int)ceil($jumrec / $limit);
		return $total_page;
	}

	function get_link($attribut = "", $jumrec = 1, $limit = 1, $page = 1)
	{
		// Normalisasi input
		$page   = (int)$page;
		$limit  = (int)$limit;
		$jumrec = (int)$jumrec;

		// Pastikan limit valid
		if ($limit < 1) $limit = 1;

		$total_page = $this->get_total_page($jumrec, $limit);

		// Kalau tidak ada halaman, kembalikan string kosong
		if ($total_page < 1) {
			return "";
		}

		// Clamp halaman saat ini
		if ($page < 1) {
			$page = 1;
		} elseif ($page > $total_page) {
			$page = $total_page;
		}

		$page_link = "";

		// Link pertama
		$page_link .= "<li><a href='index.php?" . $attribut . "1' title='Awal'>&laquo;</a></li>";

		// Link halaman 1..N
		for ($i = 1; $i <= $total_page; $i++) {
			if ($i === $page) {
				$page_link .= "<li class='active'><a href='index.php?" . $attribut . $i . "' title='Halaman $i'>$i</a></li>";
			} else {
				$page_link .= "<li><a href='index.php?" . $attribut . $i . "' title='Halaman $i'>$i</a></li>";
			}
		}

		// Link terakhir
		$page_link .= "<li><a href='index.php?" . $attribut . $total_page . "' title='Akhir' class='paging_next'>&raquo;</a></li>";

		return $page_link;
	}

	function show($attribut = "", $jumrec = 1, $limit = 1, $page = 1)
	{
		$total_page = $this->get_total_page($jumrec, $limit);
		if ($total_page < 1)
			return false;

		return "<ul class='pagination'>" . $this->get_link($attribut, $jumrec, $limit, $page) . "</ul>";
	}
}
