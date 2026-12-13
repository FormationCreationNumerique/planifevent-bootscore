
<?php //wp_head(); ?>



<div class="container-fluid">
	
	<!-- 
	=============================================================================
						Corps de page
	=============================================================================
	-->


	<div class="row">
		<div class="col-md-12">
			<h4 class="subtitle">Planning de tous les <?php echo getSecteurName(getURLEventID());?></h4>
			<span class="badge text-bg-secondary">inscrit sans quotas</span>
			<span class="badge text-bg-info">inscrit minimum atteint sans quota max</span>
			<span class="badge text-bg-success">inscrit maximal atteint</span>
			<span class="badge text-bg-warning">inscrit minimum atteint, quota max non atteint</span>
			<span class="badge text-bg-danger">manque des inscrits (aucun ou minimum pas atteint)</span>
		</div>
	</div>
	<div class="row" id="rowTitlePeriode">
		<div class="col-md-10 wp-bp-content-width">
			<?php  echo getHTMLSelectPeriodPubliOfEvent($idEvent, false, "resetCalendar(this);", "selectPeriodeCoupsFeu"); ?>
		</div>
	</div>
	<div class="row" id="mainContainer">
		<div class="col-md-12">
			<!--div class="row">
				<div class="col-4">
					<div class="list-group" id="list-tab" role="tablist">
					<a class="list-group-item list-group-item-action active" id="list-home-list" data-bs-toggle="list" href="#list-home" role="tab" aria-controls="home">Home</a>
					<a class="list-group-item list-group-item-action" id="list-profile-list" data-bs-toggle="list" href="#list-profile" role="tab" aria-controls="profile">Profile</a>
					<a class="list-group-item list-group-item-action" id="list-messages-list" data-bs-toggle="list" href="#list-messages" role="tab" aria-controls="messages">Messages</a>
					<a class="list-group-item list-group-item-action" id="list-settings-list" data-bs-toggle="list" href="#list-settings" role="tab" aria-controls="settings">Settings</a>
					</div>
				</div>
				<div class="col-8">
					<div class="tab-content" id="nav-tabContent">
					<div class="tab-pane fade show active" id="list-home" role="tabpanel" aria-labelledby="list-home-list">...</div>
					<div class="tab-pane fade" id="list-profile" role="tabpanel" aria-labelledby="list-profile-list">...</div>
					<div class="tab-pane fade" id="list-messages" role="tabpanel" aria-labelledby="list-messages-list">...</div>
					<div class="tab-pane fade" id="list-settings" role="tabpanel" aria-labelledby="list-settings-list">...</div>
					</div>
				</div>
			</div-->

			<div id="">
				<table id="calendar" class="table table-scroll table-striped">
				</table>
			</div>
			<div id="loaderCalendar" class="invisible alert alert-primary">
				<div ><i class="fa fa-refresh fa-spin"></i> Chargement du calendrier ...</div>
			</div>

		</div>
	</div>
</div>

