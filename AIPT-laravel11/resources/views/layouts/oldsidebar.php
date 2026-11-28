<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="index3.html" class="brand-link">
      <img src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light">{{ config('app.name') }}</span>
    </a>
    
    <!-- Sidebar -->
    
    
    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        
        <div class="info">
          <a href="{{ route('home') }}" class="d-block"> @if(auth()->check() == true)
              {{ Auth::user()->username }}
              @endif</a>
        </div>
      </div>

      <!-- SidebarSearch Form -->
      <div class="form-inline">
        <div class="input-group" data-widget="sidebar-search">
          <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
          <div class="input-group-append">
            <button class="btn btn-sidebar">
              <i class="fas fa-search fa-fw"></i>
            </button>
          </div>
        </div>
      </div>

      @if(auth()->user()->username == 'AIPT_Test1')
      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Users
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('users.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Users</p>
                </a>
              </li>
              
            </ul>
          </li>        
          <br>
             

        </ul>
      </nav>
      
      @elseif(auth()->user()->department_id == 7)
      
      <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="index3.html" class="brand-link">
      <img src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light">{{ config('app.name') }}</span>
    </a>
    
    <!-- Sidebar -->

    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        
        <div class="info">
          <a href="{{ route('tmw.drafts.index') }}" class="d-block"> @if(auth()->check() == true)
              {{ Auth::user()->username }}
              @endif</a>
        </div>
      </div>

      <!-- SidebarSearch Form -->
      <div class="form-inline">
        <div class="input-group" data-widget="sidebar-search">
          <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
          <div class="input-group-append">
            <button class="btn btn-sidebar">
              <i class="fas fa-search fa-fw"></i>
            </button>
          </div>
        </div>
      </div>
      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
        
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Our Image Detection Tool
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="https://1724-35-234-49-167.ngrok-free.app" class="nav-link" target="_blank">
                <i class="fas fa-user"></i>
                  <p>Show The Tool</p>
                </a>
              </li> 
            </ul>
          </li>
          <br>
       
             
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                    our Drafts
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
              <a href="{{ route('tmw.drafts.create') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Create Drafts</p>
                </a>
              </li>
            </ul>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('tmw.drafts.index') }}" class="nav-link" >
                <i class="fas fa-user"></i>
                  <p>Show Drafts</p>
                </a>
              </li>
            </ul>
          
           
          </li>
          <br>

             <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Associates
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="{{ route('associates.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Associates</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
                <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Applicant
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="{{ route('applicants.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Applicants</p>
                </a>
              </li>
            </ul>
          </li>

            <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Clients
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="{{ route('clients.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Clients</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
          
           <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                TradeMarks
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                 <a href="{{ route('tmw.tm.index') }}" class="nav-link" >
                <i class="fas fa-user"></i>
                  <p>Show TradeMarks</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
          
          
          <br>
            </ul>
          </li>
        </ul>
      </nav>
      
    </div>
    <!-- /.sidebar -->
  </aside>
  
      <!-- /.sidebar-menu -->
      @else 
 <!-- Sidebar Menu -->
 <nav class="mt-2">
     
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
          @if(auth()->user()->role_id == 1)
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Users
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('users.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Users</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('users.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Users</p>
                </a>
              </li>
            </ul>
          </li>  
          
          
           <!-- <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                    Access to other Moduels
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
              <a href="https://aipterp.com/home" class="nav-link" target="_blank">
                <i class="fas fa-user"></i>
                  <p>TM</p>
                </a>
              </li>
            </ul>

            <ul class="nav nav-treeview">
              <li class="nav-item">
              <a href="https://aipterp.com/tmw" class="nav-link" target="_blank">
                <i class="fas fa-user"></i>
                  <p>TMW</p>
                </a>
              </li>
            </ul>

            <ul class="nav nav-treeview">
              <li class="nav-item">
              <a href="https://aipterp.com/patents" class="nav-link" target="_blank">
                <i class="fas fa-user"></i>
                  <p>Patents</p>
                </a>
              </li>
            </ul>
          </li> -->
          <br>
          
          @endif
          <br>

          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Status
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('methodes.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Status</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('methodes.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Status</p>
                </a>
              </li>
            </ul>
          </li>

          <br>


          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                procedures
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('procedures.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add procedure</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('procedures.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show procedures</p>
                </a>
              </li>
            </ul>
          </li>

          <br>


          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Associates
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('associates.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Associate</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('associates.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Associates</p>
                </a>
              </li>
            </ul>
          </li>

          <br>


          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Notification
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              
              <li class="nav-item">
                <a href="{{ route('notifications.notificationall') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Notifications</p>
                </a>
              </li>
            </ul>
          </li>

          <br> 

          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Applicant
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('applicants.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Applicant</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('applicants.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Applicants</p>
                </a>
              </li>
            </ul>
          </li>

          <br>
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                departments
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('departments.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add department</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('departments.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show departments</p>
                </a>
              </li>
            </ul>
          </li>

          <br>

          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Clients
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('clients.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Client</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('clients.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Clients</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                TradeMarks
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('trademarkstkts.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add TradeMark</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('trademarkstkts.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show TradeMarks</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('trademarkstkts.brachedtrademarkstkts_view') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Breached Tickets</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('trademarkstkts.request_report') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show TradeMark Report</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('trademarkstkts.empty') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show No Images TradeMarks</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
          
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Excel Importing   
              </p>
            </a>
            <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('import-view') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Uploading  </p>
                </a>
              </li>
              
            </ul>
            
            <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('delete-view') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>deleting  </p>
                </a>
              </li>
            </ul>
            
             <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('proccess-view') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>proccess images  </p>
                </a>
              </li>
            </ul>
            
               <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('calsses-seeding') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>calsses seeding  </p>
                </a>
              </li>
            </ul>
            
          </li>
          <br>
          
          
          
                    <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                    Products Recogniser
              </p>
            </a>
            <ul class="nav nav-treeview">

              <li class="nav-item">
              <a href="{{ route('recogniser.importView') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Import Excel</p>
                </a>
              </li>
            </ul>

            <ul class="nav nav-treeview">
              <li class="nav-item">
              <a href="{{ route('recogniser.importView') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Seach about something</p>
                </a>
              </li>
            </ul>

          </li>
          <br>
          
          
          
           <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Requirments
                
              </p>
            </a>
            <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('requirments.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Requirments</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('requirments.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Requirments</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('requirments.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>select Requirments</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
        
          
            @if(auth()->user()->role_id == 1)
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Roles
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('roles.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Roles</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('roles.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Roles</p>
                </a>
              </li>
            </ul>
          </li>
          @endif
           @if(auth()->user()->role_id == 13 || auth()->user()->role_id == 1 || auth()->user()->role_id == 2)
            <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Our Image Detection Tool
                
              </p>
            </a>
            <ul class="nav nav-treeview">
                 <li class="nav-item">
                <a href="https://1724-35-234-49-167.ngrok-free.app" class="nav-link" target="_blank">
                <i class="fas fa-user"></i>
                  <p>Show The Tool</p>
                </a>
              </li> 
            </ul>
          </li>
          <br>
       
       
                 <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                Requirments
                
              </p>
            </a>
            <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('requirments.create') }}" class="nav-link">
                <i class="fas fa-user-plus"></i>
                  <p>Add Requirments</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('requirments.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Show Requirments</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('requirments.index') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>select Requirments</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
          
          
          
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                POA
                
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="/view-pdf" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>select POA</p>
                </a>
              </li>
            </ul>
          </li>
          <br>
          
          
             
          <li class="nav-item">
            <a href="#" class="nav-link active">
            <i class="fas fa-user"></i>                        
                <p>
                    our Drafts
              </p>
            </a>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
              <a href="{{ route('tmw.drafts.create') }}" class="nav-link">
                <i class="fas fa-user"></i>
                  <p>Create Drafts</p>
                </a>
              </li>
            </ul>
            <ul class="nav nav-treeview">
              
              <li class="nav-item">
                <a href="{{ route('tmw.drafts.index') }}" class="nav-link" >
                <i class="fas fa-user"></i>
                  <p>Show Drafts</p>
                </a>
              </li>
            </ul>
          
           
          </li>
          <br>
          @endif
         
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
      @endif
    </div>
    <!-- /.sidebar -->
  </aside>