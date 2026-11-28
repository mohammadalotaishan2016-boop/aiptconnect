<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

</head>
<body class="hold-transition sidebar-mini layout-fixed">

                <table id="example1" class="table table-bordered "> 
                  <thead id='headers'>
                    <tr>
                      
                       
                        <th style=>
                        Reference
                        </th>
                        <th style=>
                        Procedure
                        </th>
                        <th style=>
                        Applicant's Name
                        </th>
                        <th style=>
                        Associate Name 
                        </th>
                        <th style=>
                        Trademark Name 
                        </th>                       
                        <th style=>
                        LOGO
                        </th>
                        <th style=>
                        Class
                        </th>
                     
                        <th style=>
                            Filing NO.
                        </th>
                        
                         <th style=>
                            Filing date.
                        </th>
                        <th style=>
                        Renewal date
                        </th>
                        <th style=>
                        Client
                        </th>
                        <th style=>
                        Status
                        </th>
                         <th style=>
                        show
                        </th>
                       
                    </tr>
                  </thead>
                  <tbody>
              
                
                    
                  @foreach ($trademarkstkts as $trademarks)
                    <tr>    
                                                    
                        <td>{{ $trademarks->aiptref }}</td>
                        <td>{{ $trademarks->procedure_name }}</td>
                        <td>{{ $trademarks->name }}</td>
                        <td>{{ $trademarks->associate_name }}
                        </td>
                        <td>{{ $trademarks->trademark_name }}</td>
                      
                        <td>{{ $trademarks->class }}</td>
                        <td>{{ $trademarks->filing_no }}</td>
                         <td>{{ $trademarks->filing_date }}</td>
                           <td>{{ $trademarks->renewal_date }}</td>
                        <td>{{ $trademarks->client_name }}</td>
                       
                        <td color="{{ $trademarks->color}}">
                         {{ $trademarks->_methode_name }}
                        </td>
                      
                    </tr>
                  @endforeach
                  
                
                  </tbody>
                </table>
</body>
</html>
